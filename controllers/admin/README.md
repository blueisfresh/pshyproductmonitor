### High-Level Overview: The Big Picture

Imagine your module is a small application running inside PrestaShop. The three files you have represent the three core layers of this application:

1.  **`pshyproductmonitor.php` (The "Brain" or "Entry Point"):** This is the main file. PrestaShop interacts with it directly to know what your module is, how to install/uninstall it, and how to create its entry point in the back office menu. It acts as the module's identity card and registration form.
2.  **`AdminProductPriceMonitorController.php` (The "Engine" or "Logic Layer"):** This file does all the heavy lifting. When an admin clicks on your module's menu item, this controller is executed. Its job is to fetch the raw data from the database, process it, calculate the final prices, and prepare it for display. It's where all the business logic resides.
3.  **`list.tpl` (The "Blueprint" or "Presentation Layer"):** This is a template file that defines the final HTML output. It receives the prepared data from the controller and arranges it into a user-friendly table. It knows nothing about the database; its only job is to display the data it's given.

---

### File 1: `pshyproductmonitor.php` - The Brain

This file manages the module's lifecycle and integration with the PrestaShop back office.

#### `__construct()` - The Identity Card

```php
public function __construct()
{
    $this->name = 'pshyproductmonitor'; // Unique internal name
    $this->tab = 'administration';      // Category in the module list
    $this->version = '1.0.0';           // Your module's version
    $this->author = 'blueisfresh';       // Your name
    $this->ps_versions_compliancy = [    // Critical for compatibility
        'min' => '9.0.0',
        'max' => _PS_VERSION_,
    ];
    $this->bootstrap = true;            // Use Bootstrap styling for forms
    parent::__construct();              // Call the parent constructor
    $this->displayName = $this->l('Product Price Monitor'); // Public name
    $this->description = $this->l('...');                   // Public description
    $this->confirmUninstall = $this->l('...');              // Uninstall warning
}
```

- **`$this->name`**: The unique, machine-readable name for your module. Must match the folder and main PHP file name.
- **`$this->ps_versions_compliancy`**: This is what fixed your installation error. It tells PrestaShop which versions your module is compatible with.
- **`$this->displayName` and `$this->description`**: These are the human-readable texts that appear in the Module Manager. The `$this->l()` function is used for translation.

#### `install()` - The Setup Routine

This method runs _once_ when you click "Install."

```php
public function install()
{
    if (!parent::install()) {
        return false;
    }
    // ... create the Admin Tab ...
    return true;
}
```

Its primary job is to set up everything your module needs to function. The most important part here is creating the **Admin Tab**:

```php
$tab = new Tab();
$tab->class_name = 'AdminProductPriceMonitor';
$tab->module = $this->name;
$tab->id_parent = (int)Tab::getIdFromClassName('AdminCatalog');
// ...
$tab->add();
```

- **What is a "Tab"?** In PrestaShop, a "Tab" is an entry in the back office menu. This code creates a new, clickable menu item.
- **`$tab->class_name = 'AdminProductPriceMonitor'`**: This is the crucial link. It tells PrestaShop: "When this menu item is clicked, you must load and run the `AdminProductPriceMonitorController`."
- **`$tab->id_parent = (int)Tab::getIdFromClassName('AdminCatalog')`**: This places your new menu item under the "Catalog" section in the back office, which is the logical place for it.

#### `uninstall()` - The Cleanup Crew

This runs when you uninstall the module. It reverses what `install()` did, ensuring your module leaves no mess behind.

```php
$id_tab = (int)Tab::getIdFromClassName('AdminProductPriceMonitor');
if ($id_tab) {
    $tab = new Tab($id_tab);
    $tab->delete();
}
```

- It finds the Tab it created during installation by its `class_name` and deletes it from the database, removing it from the back office menu.

#### `getContent()` - The Configuration Redirect

This method is called when an admin clicks the "Configure" button for your module in the Module Manager.

```php
public function getContent()
{
    Tools::redirectAdmin($this->context->link->getAdminLink('AdminProductPriceMonitor'));
}
```

- Instead of showing a configuration page (which many modules do), yours cleverly **redirects the user directly to the main controller page**. This is a great user experience choice, as the primary function of your module is to view the list, not to configure settings.

---

### File 2: `AdminProductPriceMonitorController.php` - The Engine

This is where the real work happens. It's executed every time you visit the "Product Price Monitor" page in the back office.

#### `__construct()` - The Controller's Setup

```php
public function __construct()
{
    // ...
    parent::__construct();
    $this->meta_title = $this->module->l('Product Price Monitor');
    // ...
}
```

- `extends ModuleAdminController`: This tells PrestaShop that this is a special controller for the back office that belongs to a module. This inheritance gives it access to important context like `$this->context` and `$this->module`.
- `$this->module->l()`: Notice the change here from `$this->l()`. Controllers don't have a built-in translation method, but they have a link to their parent module (`$this->module`), so they use the parent module's `l()` method for translations.

#### `renderList()` - The Main Workflow

This is the main function that generates the page content.

1.  **Get Context:** It first gets the current admin's language (`$id_lang`) and shop (`$id_shop`). These are essential for fetching the correct data (e.g., product names in French, prices for the French shop).

2.  **The SQL Query:** This is the heart of the data retrieval.

    - **`_DB_PREFIX_`**: This PrestaShop constant is automatically replaced with your database prefix (e.g., `pshy_`), making your module portable to any PrestaShop installation.
    - **`JOIN`s**: It links multiple tables together:
      - `pshy_product`: The base product data.
      - `pshy_product_shop`: Shop-specific data like price.
      - `pshy_product_lang`: Language-specific data like the product's name.
      - `pshy_image`: To get the ID of the cover image.
      - `pshy_product_attribute` & `pshy_product_attribute_shop`: To get price modifications for the product's default combination (e.g., size L costs +$5).
    - **`LEFT JOIN` on `pshy_specific_price` (twice!)**: This is the clever part.
      - **`sp_active`**: The first join looks for a specific price where the current date (`NOW()`) is **between** the `from` and `to` dates. This finds the _currently active_ sale price.
      - **`sp_prev`**: The second join looks for a specific price where the `to` date is **in the past** (`< NOW()`). This finds all _previously ended_ sale prices.
    - **`GROUP BY p.id_product`**: Because a product could have many previous specific prices, this collapses all the data into a single, unique row for each product.
    - **`MIN()` / `MAX()`**: These aggregate functions are used to satisfy modern SQL rules (`ONLY_FULL_GROUP_BY`). They ensure that for each product group, a single, predictable value is chosen for each column. For `MAX(sp_prev.to)`, it specifically helps find the most recently ended promotion.

3.  **The `foreach` Loop (Data Processing):** The raw data from the database is rarely perfect for display. This loop refines it.

    - It calculates the **final effective price** in PHP. This is much safer than doing complex math in SQL. It correctly applies reductions based on whether they are a fixed "amount" or a "percentage."
    - It does the same calculation for the "last specific price."
    - It uses `$this->context->link->getImageLink()` to build a proper, SEO-friendly URL for the product image.
    - It uses `sprintf()` and `$this->module->l()` to create user-friendly, translatable text strings like "Special from [date] to [date]".
    - Crucially, it prepares a new array, `$processed_products`, containing clean, ready-to-display data. It passes raw numbers for prices (e.g., `base_price_raw`) because the template will handle the currency formatting.

4.  **`smarty->assign()` and `smarty->fetch()`:**
    - `assign()`: This hands over the clean `$processed_products` array to the Smarty template engine.
    - `fetch()`: This command tells Smarty: "Take the `list.tpl` file, inject this data into it, and give me back the final HTML."

---

### File 3: `list.tpl` - The Blueprint

This file has one job: to display the data it receives from the controller. It uses the [Smarty](https://www.smarty.net/) template language.

```smarty
<td>{displayPrice price=$product.base_price_raw}</td>
<td>
    {if $product.last_specific_price_raw !== null}
        {displayPrice price=$product.last_specific_price_raw} ({$product.last_specific_price_date})
    {else}
        {l s='N/A (no previous specific price)' mod='pshyproductmonitor'}
    {/if}
</td>
```

- **`{foreach ...}`**: This loops through the `products_list` array that was assigned by the controller.
- **`{$product.name}`**: This is how you print a value from the array.
- **`{displayPrice price=$product.base_price_raw}`**: This is a special PrestaShop function available _only within Smarty_. You give it a raw number (`base_price_raw`), and it automatically formats it with the correct currency symbol, decimal places, and formatting for the current language. This is why we passed the raw numbers from the controller—it separates the logic (calculation) from the presentation (formatting).
- **`{if ...}`**: This shows conditional logic. It checks if `last_specific_price_raw` is not null. If it has a value, it displays the formatted price and date; otherwise, it displays the "N/A" message.
- **`{l s='...'}`**: This is the Smarty version of the translation function.

### The Complete Workflow (Putting It All Together)

1.  Admin installs the module. `pshyproductmonitor.php`'s `install()` method runs, creating a new menu item ("Product Price Monitor") under "Catalog."
2.  Admin clicks the "Product Price Monitor" menu item.
3.  PrestaShop sees that this menu item is linked to the `AdminProductPriceMonitor` class and executes the `AdminProductPriceMonitorController.php` file.
4.  The controller's `renderList()` method fires. It builds and runs the complex SQL query to get raw product and pricing data.
5.  The controller loops through the raw SQL results, calculates final prices, builds image URLs, and creates a clean `$processed_products` array.
6.  The controller passes this clean array to the `list.tpl` template.
7.  The `list.tpl` template loops through the array, using `{displayPrice}` to format the numbers into currency and `{l}` to translate text, generating the final HTML table.
8.  The final HTML is sent to the admin's browser, and they see the complete, formatted list of products and prices.
