<?php

namespace Icinga\Module\Idoit\Controllers;

use Icinga\Web\Controller\ModuleController;
use Icinga\Module\Idoit\Forms\ConfigForm;

class ConfigController extends ModuleController
{
    public function indexAction()
    {
        $form = new ConfigForm();
        $form->setIniConfig($this->Config());
        $form->handleRequest();

        $this->view->form = $form;
    }
}
