<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

class PshyProductMonitor extends Module
{
    public function __construct()
    {
        $this->name = 'pshyproductmonitor';
        $this->tab = 'administration';
        $this->version = '1.0.0';
        $this->author = 'blueisfresh';
        $this->need_instance = 0; // No need to load the module's class when displaying the "Modules" page
        $this->ps_versions_compliancy = [
            'min' => '9.0.0', // Change this from '9.1' to '9.0.0' or '9.0'
            'max' => _PS_VERSION_,
        ];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Product Price Monitor');
        $this->description = $this->l('Displays a list of products with current, special, and last known specific prices.');

        $this->confirmUninstall = $this->l('Are you sure you want to uninstall this module?');
    }

    public function install()
    {
        // 1. Install parent module
        if (!parent::install()) {
            return false;
        }

        // 2. Create an Admin Tab for your module
        $tab = new Tab();
        $tab->class_name = 'AdminProductPriceMonitor';
        $tab->module = $this->name;
        $tab->id_parent = (int) Tab::getIdFromClassName('AdminCatalog'); // Places the tab under "Catalog"
        $tab->active = 1; // Makes the tab active
        $tab->name = array(); // Initializes the localized name container
        foreach (Language::getLanguages(true) as $lang) {
            $tab->name[$lang['id_lang']] = $this->l('Product Price Monitor');
        } // Iterate through all languages to set the name
        if (!$tab->add()) { // Calls Tab::add() to insert the tab into the database
            return false;
        }

        return true;
    }

    public function uninstall()
    {
        // 1. Uninstall parent module
        if (!parent::uninstall()) {
            return false;
        }

        // 2. Delete the Admin Tab
        $id_tab = (int) Tab::getIdFromClassName('AdminProductPriceMonitor');
        if ($id_tab) {
            $tab = new Tab($id_tab);
            $tab->delete();
        }

        return true;
    }

    /**
     * This method renders the module's administrative panel.
     * It will redirect to your admin controller.
     */
    public function getContent() // This method is called when the user clicks on "Configure" in the modules list
    {
        Tools::redirectAdmin($this->context->link->getAdminLink('AdminProductPriceMonitor'));
    }
}