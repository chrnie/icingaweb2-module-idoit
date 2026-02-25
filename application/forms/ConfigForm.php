<?php

namespace Icinga\Module\Idoit\Forms;

use Icinga\Web\Form;
use Icinga\Application\Config;

class ConfigForm extends Form
{
    /** @var Config */
    protected $config;

    public function init()
    {
        $this->setName('form_config_idoit');
        $this->setSubmitLabel($this->translate('Save Changes'));
    }

    public function setIniConfig(Config $config)
    {
        $this->config = $config;
        return $this;
    }

    public function createElements(array $formData)
    {
        $this->addElement('text', 'url', [
            'label'       => $this->translate('i-doit URL'),
            'description' => $this->translate('Base URL of the i-doit instance, e.g. https://idoit.example.com'),
            'required'    => true,
        ]);

        $this->addElement('text', 'api_key', [
            'label'       => $this->translate('API Key'),
            'description' => $this->translate('i-doit API key'),
            'required'    => true,
        ]);

        $this->addElement('text', 'username', [
            'label'       => $this->translate('Username'),
            'description' => $this->translate('i-doit username (optional, in addition to the API key)'),
            'required'    => false,
        ]);

        $this->addElement('password', 'password', [
            'label'       => $this->translate('Password'),
            'description' => $this->translate('i-doit password'),
            'required'    => false,
        ]);

        $this->addElement('checkbox', 'verify_ssl', [
            'label'       => $this->translate('Verify SSL Certificate'),
            'description' => $this->translate('Verify the SSL certificate of the i-doit instance'),
            'value'       => true,
        ]);
    }

    public function onSuccess()
    {
        $section = $this->config->getSection('idoit');
        $section->url        = $this->getValue('url');
        $section->api_key    = $this->getValue('api_key');
        $section->username   = $this->getValue('username');
        $section->password   = $this->getValue('password');
        $section->verify_ssl = $this->getValue('verify_ssl') ? '1' : '0';

        $this->config->saveIni();

        $this->setSuccessMessage($this->translate('Configuration has been saved'));
    }

    public function onRequest()
    {
        $section = $this->config->getSection('idoit');
        $this->populate([
            'url'        => $section->get('url'),
            'api_key'    => $section->get('api_key'),
            'username'   => $section->get('username'),
            'password'   => $section->get('password'),
            'verify_ssl' => $section->get('verify_ssl', '1') === '1',
        ]);
    }
}
