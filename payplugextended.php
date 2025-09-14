<?php
/**
 * Extension pour PayPlug - Gestion des montants séparés pour Oney 3x et 4x
 *
 * @author SJ4WEB
 * @version 1.0.0
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class PayplugExtended extends Module
{
    public function __construct()
    {
        $this->name = 'payplugextended';
        $this->tab = 'payments_gateways';
        $this->version = '1.0.0';
        $this->author = 'SJ4WEB';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('PayPlug Extended');
        $this->description = $this->l('Extension pour PayPlug permettant de configurer des montants minimum séparés pour Oney 3x et 4x');
        $this->confirmUninstall = $this->l('Êtes-vous sûr de vouloir désinstaller ce module ?');

        $this->ps_versions_compliancy = ['min' => '1.7', 'max' => _PS_VERSION_];
    }

    public function install()
    {
        // Vérifier que PayPlug est installé
        if (!Module::isInstalled('payplug')) {
            $this->_errors[] = $this->l('Le module PayPlug doit être installé avant ce module.');
            return false;
        }

        return parent::install()
            && $this->registerHook('actionPresentPaymentOptions')
            && Configuration::updateValue('PAYPLUG_EXT_ONEY_3X_MIN', '100')
            && Configuration::updateValue('PAYPLUG_EXT_ONEY_4X_MIN', '150');
    }

    public function uninstall()
    {
        return parent::uninstall()
            && Configuration::deleteByName('PAYPLUG_EXT_ONEY_3X_MIN')
            && Configuration::deleteByName('PAYPLUG_EXT_ONEY_4X_MIN');
    }

    public function getContent()
    {
        $output = null;

        if (Tools::isSubmit('submit' . $this->name)) {
            $oney_3x_min = (float)Tools::getValue('PAYPLUG_EXT_ONEY_3X_MIN');
            $oney_4x_min = (float)Tools::getValue('PAYPLUG_EXT_ONEY_4X_MIN');

            if ($oney_3x_min < 0 || $oney_4x_min < 0) {
                $output .= $this->displayError($this->l('Les montants doivent être positifs'));
            } else {
                Configuration::updateValue('PAYPLUG_EXT_ONEY_3X_MIN', $oney_3x_min);
                Configuration::updateValue('PAYPLUG_EXT_ONEY_4X_MIN', $oney_4x_min);
                $output .= $this->displayConfirmation($this->l('Configuration mise à jour'));
            }
        }

        return $output . $this->displayForm();
    }

    public function displayForm()
    {
        $default_lang = (int)Configuration::get('PS_LANG_DEFAULT');

        $fields_form[0]['form'] = [
            'legend' => [
                'title' => $this->l('Configuration des montants Oney'),
            ],
            'input' => [
                [
                    'type' => 'text',
                    'label' => $this->l('Montant minimum pour Oney 3x (€)'),
                    'name' => 'PAYPLUG_EXT_ONEY_3X_MIN',
                    'size' => 20,
                    'required' => true,
                    'desc' => $this->l('Montant minimum pour activer le paiement en 3x')
                ],
                [
                    'type' => 'text',
                    'label' => $this->l('Montant minimum pour Oney 4x (€)'),
                    'name' => 'PAYPLUG_EXT_ONEY_4X_MIN',
                    'size' => 20,
                    'required' => true,
                    'desc' => $this->l('Montant minimum pour activer le paiement en 4x')
                ]
            ],
            'submit' => [
                'title' => $this->l('Sauvegarder'),
                'class' => 'btn btn-default pull-right'
            ]
        ];

        $helper = new HelperForm();

        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;

        $helper->default_form_language = $default_lang;
        $helper->allow_employee_form_lang = $default_lang;

        $helper->title = $this->displayName;
        $helper->show_toolbar = true;
        $helper->toolbar_scroll = true;
        $helper->submit_action = 'submit' . $this->name;
        $helper->toolbar_btn = [
            'save' => [
                'desc' => $this->l('Sauvegarder'),
                'href' => AdminController::$currentIndex . '&configure=' . $this->name . '&save' . $this->name .
                    '&token=' . Tools::getAdminTokenLite('AdminModules'),
            ],
            'back' => [
                'href' => AdminController::$currentIndex . '&token=' . Tools::getAdminTokenLite('AdminModules'),
                'desc' => $this->l('Retour à la liste')
            ]
        ];

        $helper->fields_value['PAYPLUG_EXT_ONEY_3X_MIN'] = Configuration::get('PAYPLUG_EXT_ONEY_3X_MIN');
        $helper->fields_value['PAYPLUG_EXT_ONEY_4X_MIN'] = Configuration::get('PAYPLUG_EXT_ONEY_4X_MIN');

        return $helper->generateForm($fields_form);
    }


    public function hookActionPresentPaymentOptions($params)
    {
        // Seulement sur les pages de checkout
        if ($this->context->controller->php_self !== 'order') {
            return '';
        }

        $cart = $this->context->cart;
        if (!Validate::isLoadedObject($cart)) {
            return;
        }

        $cart_amount = $cart->getOrderTotal(true);
        $min_3x = (float)Configuration::get('PAYPLUG_EXT_ONEY_3X_MIN');
        $min_4x = (float)Configuration::get('PAYPLUG_EXT_ONEY_4X_MIN');

        // DEBUG: Log pour comprendre la structure
        //error_log('DEBUG PayPlugExt - Cart amount: ' . $cart_amount);
        //error_log('DEBUG PayPlugExt - Min 3x: ' . $min_3x . ', Min 4x: ' . $min_4x);
        //error_log('DEBUG PayPlugExt - Payment options structure: ' . print_r($params['paymentOptions'], true));

        foreach ($params['paymentOptions'] as $key => $option) {
            if ($key === 'payplug') {
                //error_log('DEBUG PayPlugExt - Processing payplug options');
                if(is_array($option)) {
                    foreach ($option as $key_option => $payplug_option) {
                        //error_log('DEBUG PayPlugExt - Option ' . $key_option . ': ' . print_r($payplug_option, true));
                        
                        // Vérifier si c'est une option Oney
                        if (isset($payplug_option['inputs']['method']['value']) && $payplug_option['inputs']['method']['value'] === 'oney') {
                            // Récupérer le type Oney (x3_without_fees, x4_without_fees, etc.)
                            $oney_type = isset($payplug_option['inputs']['oney_type']['value']) ? $payplug_option['inputs']['oney_type']['value'] : '';
                            
                            if (strpos($oney_type, 'x3') !== false && $cart_amount < $min_3x) {
                                //error_log('DEBUG PayPlugExt - Removing 3x option: ' . $oney_type);
                                unset($params['paymentOptions'][$key][$key_option]);
                            }
                            if (strpos($oney_type, 'x4') !== false && $cart_amount < $min_4x) {
                                //error_log('DEBUG PayPlugExt - Removing 4x option: ' . $oney_type);
                                unset($params['paymentOptions'][$key][$key_option]);
                            }
                        }
                    }
                } else {
                    //error_log('DEBUG PayPlugExt - Single option: ' . print_r($option, true));
                    
                    // Même logique pour option unique
                    if (isset($option['inputs']['method']['value']) && $option['inputs']['method']['value'] === 'oney') {
                        $oney_type = isset($option['inputs']['oney_type']['value']) ? $option['inputs']['oney_type']['value'] : '';
                        
                        if (strpos($oney_type, 'x3') !== false && $cart_amount < $min_3x) {
                            //error_log('DEBUG PayPlugExt - Removing single 3x option: ' . $oney_type);
                            unset($params['paymentOptions'][$key]);
                        }
                        if (strpos($oney_type, 'x4') !== false && $cart_amount < $min_4x) {
                            //error_log('DEBUG PayPlugExt - Removing single 4x option: ' . $oney_type);
                            unset($params['paymentOptions'][$key]);
                        }
                    }
                }

            }
        }
    }


    /**
     * Méthode statique pour vérifier si un montant Oney est valide
     */
    public static function isOneyAmountValid($oney_type, $amount)
    {
        if (strpos($oney_type, 'x3') !== false) {
            $min_amount = (float)Configuration::get('PAYPLUG_EXT_ONEY_3X_MIN');
            return $amount >= $min_amount;
        }

        if (strpos($oney_type, 'x4') !== false) {
            $min_amount = (float)Configuration::get('PAYPLUG_EXT_ONEY_4X_MIN');
            return $amount >= $min_amount;
        }

        return true;
    }
}