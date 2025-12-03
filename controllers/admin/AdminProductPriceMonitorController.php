<?php

class AdminProductPriceMonitorController extends ModuleAdminController // this is a special controller for module admin pages; That's why the class has access $this->context & $this->module
{
    public function __construct()
    {
        $this->bootstrap = true;
        $this->context = Context::getContext(); // Gets the current admin language and shop
        $this->table = 'product'; // Main table for listing
        $this->className = 'Product'; // Main class for listing

        $this->lang = false; // We handle language in our query
        $this->list_no_link = true; // No default link on rows

        parent::__construct();

        $this->meta_title = $this->module->l('Product Price Monitor');
        if (empty($this->toolbar_title)) {
            $this->toolbar_title = $this->meta_title;
        }
    }


    public function index()
    {
        $this->content .= $this->renderList(); // Append our custom list to the content
        return parent::index();
    }

    public function renderList()
    {
        // Get current language and shop IDs
        $id_lang = (int) $this->context->language->id; // This is the ID we'll pass explicitly
        $id_shop = (int) $this->context->shop->id;

        // --- SQL Query (now fully working and adapted for PrestaShop PHP) ---
        // --- UPDATED AND MORE ROBUST SQL QUERY ---
        $sql = '
            SELECT
                p.id_product,
                MIN(pl.name) AS product_name,
                (
                    SELECT i.id_image
                    FROM ' . _DB_PREFIX_ . 'image i
                    JOIN ' . _DB_PREFIX_ . 'image_shop `is` ON i.id_image = is.id_image
                    WHERE i.id_product = p.id_product AND is.id_shop = ' . (int) $id_shop . '
                    ORDER BY i.cover DESC, i.position ASC
                    LIMIT 1
                ) AS id_image,
                MIN(ps.price) AS base_price,
                MIN(pas.price) AS variant_impact_price,
                MIN(ps.price + COALESCE(pas.price, 0)) AS current_base_variant_price,

                -- Active Specific Price (current special price)
                MAX(sp_active.id_specific_price) AS active_specific_price_id,
                MIN(sp_active.price) AS active_specific_price_override,
                MIN(sp_active.reduction) AS active_specific_reduction,
                MIN(sp_active.reduction_type) AS active_specific_reduction_type,
                MIN(sp_active.`from`) AS active_specific_from,
                MIN(sp_active.`to`) AS active_specific_to,

                -- Previous Specific Price (last special price that ended)
                MAX(CASE WHEN sp_prev.`to` IS NOT NULL THEN sp_prev.id_specific_price END) AS prev_specific_price_id,
                MIN(CASE WHEN sp_prev.`to` IS NOT NULL THEN sp_prev.price END) AS prev_specific_price_override,
                MIN(CASE WHEN sp_prev.`to` IS NOT NULL THEN sp_prev.reduction END) AS prev_specific_reduction,
                MIN(CASE WHEN sp_prev.`to` IS NOT NULL THEN sp_prev.reduction_type END) AS prev_specific_reduction_type,
                MIN(CASE WHEN sp_prev.`to` IS NOT NULL THEN sp_prev.`from` END) AS prev_specific_from,
                MAX(sp_prev.`to`) AS prev_specific_to
            FROM
                ' . _DB_PREFIX_ . 'product p
            JOIN
                ' . _DB_PREFIX_ . 'product_shop ps ON ps.id_product = p.id_product AND ps.id_shop = ' . (int) $id_shop . '
            JOIN
                ' . _DB_PREFIX_ . 'product_lang pl ON pl.id_product = p.id_product AND pl.id_lang = ' . (int) $id_lang . ' AND pl.id_shop = ' . (int) $id_shop . '
            LEFT JOIN
                ' . _DB_PREFIX_ . 'product_attribute pa ON pa.id_product = p.id_product AND pa.default_on = 1
            LEFT JOIN
                ' . _DB_PREFIX_ . 'product_attribute_shop pas ON pas.id_product_attribute = pa.id_product_attribute AND pas.id_shop = ' . (int) $id_shop . '
            LEFT JOIN
                ' . _DB_PREFIX_ . 'specific_price sp_active
                ON sp_active.id_product = p.id_product
                AND (sp_active.id_product_attribute = 0 OR sp_active.id_product_attribute = pa.id_product_attribute)
                AND sp_active.id_shop IN (0, ' . (int) $id_shop . ')
                AND sp_active.id_currency IN (0, ' . (int) $this->context->currency->id . ')
                AND sp_active.id_country IN (0, ' . (int) $this->context->country->id . ')
                AND (
                    (sp_active.`from` IS NULL OR sp_active.`from` = "0000-00-00 00:00:00" OR sp_active.`from` <= NOW())
                    AND (sp_active.`to` IS NULL OR sp_active.`to` = "0000-00-00 00:00:00" OR sp_active.`to` >= NOW())
                )
            LEFT JOIN
                ' . _DB_PREFIX_ . 'specific_price sp_prev
                ON sp_prev.id_product = p.id_product
                AND (sp_prev.id_product_attribute = 0 OR sp_prev.id_product_attribute = pa.id_product_attribute)
                AND sp_prev.id_shop IN (0, ' . (int) $id_shop . ')
                AND sp_prev.id_currency IN (0, ' . (int) $this->context->currency->id . ')
                AND sp_prev.id_country IN (0, ' . (int) $this->context->country->id . ')
                AND sp_prev.`to` <> "0000-00-00 00:00:00" AND sp_prev.`to` < NOW()
            GROUP BY
                p.id_product
            ORDER BY
                p.id_product ASC
            LIMIT 1000
        ';

        $products_data = Db::getInstance()->executeS($sql);

        // Process data for display
        $processed_products = [];
        $image_type = 'home_default'; // Or 'medium_default', 'large_default' etc.

        foreach ($products_data as $product) {
            $id_product = (int) $product['id_product'];
            $id_image = (int) $product['id_image'];

            // Build image URL
            $image_url = $this->context->link->getImageLink(
                $product['product_name'], // SEO friendly name
                $id_image, // Image ID from our improved query
                $image_type // Image type (e.g., 'home_default')
            );
            // Use a more robust fallback if id_image is still NULL or 0
            if (!$id_image) {
                $lang_iso = Language::getIsoById($id_lang);
                $image_url = _PS_IMG_ . 'p/' . $lang_iso . '-default-' . $image_type . '.jpg';
            }


            // Calculate Current Price (Base + Variant Impact - Active Specific Price)
            $current_price_final = (float) $product['current_base_variant_price'];
            if ((int) $product['active_specific_price_id'] > 0) {
                if ((float) $product['active_specific_price_override'] >= 0) {
                    $current_price_final = (float) $product['active_specific_price_override'];
                }

                if ($product['active_specific_reduction_type'] == 'amount') {
                    $current_price_final -= (float) $product['active_specific_reduction'];
                } elseif ($product['active_specific_reduction_type'] == 'percentage') {
                    $current_price_final *= (1 - (float) $product['active_specific_reduction']);
                }
                $current_price_final = max(0, $current_price_final); // Price can't be negative
            }

            // Calculate Last Price (Previous Specific Price logic)
            $last_price_final = null;
            if ((int) $product['prev_specific_price_id'] > 0) {
                $last_price_temp = (float) $product['current_base_variant_price']; // Start with current base if no override
                if ((float) $product['prev_specific_price_override'] >= 0) {
                    $last_price_temp = (float) $product['prev_specific_price_override'];
                }

                if ($product['prev_specific_reduction_type'] == 'amount') {
                    $last_price_final = $last_price_temp - (float) $product['prev_specific_reduction'];
                } elseif ($product['prev_specific_reduction_type'] == 'percentage') {
                    $last_price_final = $last_price_temp * (1 - (float) $product['prev_specific_reduction']);
                }
                $last_price_final = max(0, $last_price_final);
            }

            $processed_products[] = [
                'id_product' => $id_product,
                'name' => $product['product_name'],
                'image_url' => $image_url,
                'edit_url' => $this->context->link->getAdminLink(
                    'AdminProducts',
                    true,
                    [],
                    [
                        'id_product' => $id_product,
                        'updateproduct' => 1,
                    ]
                ),
                'base_price_raw' => (float) $product['current_base_variant_price'],
                'current_effective_price_raw' => $current_price_final,
                'has_active_specific_price' => (int) $product['active_specific_price_id'] > 0,
                'active_special_price_info' => (int) $product['active_specific_price_id'] > 0 ?
                    sprintf(
                        $this->module->l('Special from %s to %s'),
                        Tools::displayDate($product['active_specific_from']),
                        Tools::displayDate($product['active_specific_to'])
                    ) : $this->module->l('No active special price'),
                'last_specific_price_raw' => $last_price_final,
                'last_specific_price_date' => $last_price_final !== null ? Tools::displayDate($product['prev_specific_to']) : null,
            ];
        }

        // Calculate French VAT (TVA) for each product using a standard French rate.
        // Note: this uses a fixed 20% rate (0.20). Replace with dynamic tax rule lookup if needed.
        foreach ($processed_products as &$p) {
            $french_vat_rate = 0.20; // 20% standard French TVA
            $p['french_vat_rate'] = $french_vat_rate;
            $p['french_vat_amount'] = $p['current_effective_price_raw'] * $french_vat_rate;
            $p['current_price_incl_tva'] = $p['current_effective_price_raw'] * (1 + $french_vat_rate);
        }
        unset($p);

        // Assign data to Smarty
        $this->context->smarty->assign([
            'products_list' => $processed_products,
            'module_dir' => $this->module->getPathUri(),
        ]);

        // Return the content rendered from your template
        return $this->context->smarty->fetch($this->module->getLocalPath() . 'views/templates/admin/list.tpl'); // with fetch() we tell to inject the data into list.tpl
    }
}