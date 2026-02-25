<?php

namespace Icinga\Module\Idoit\ProvidedHook\Director;

use Icinga\Application\Config;
use Icinga\Module\Director\Hook\ImportSourceHook;
use Icinga\Module\Director\Web\Form\QuickForm;
use Icinga\Module\Idoit\Api\Client;

class ImportSource extends ImportSourceHook
{
    public function getName()
    {
        return 'iDoit';
    }

    public function fetchData()
    {
        $config  = Config::module('idoit')->getSection('idoit');
        $client  = new Client(
            $config->get('url'),
            $config->get('api_key'),
            $config->get('username') ?: null,
            $config->get('password') ?: null,
            $config->get('verify_ssl', '1') === '1'
        );

        $filter = [];

        $objectType = $this->getSetting('object_type');
        if ($objectType !== null && $objectType !== '') {
            $filter['type'] = $objectType;
        }

        $objectStatus = $this->getSetting('object_status');
        if ($objectStatus !== null && $objectStatus !== 'all') {
            $filter['status'] = (int) $objectStatus;
        }

        $language = $this->getSetting('language', 'en');
        if ($language !== null && $language !== '') {
            $filter['language'] = $language;
        }

        $rows    = $client->fetchObjects($filter);
        $objects = [];
        foreach ($rows as $row) {
            $obj = new \stdClass();
            foreach (self::listColumns() as $column) {
                $obj->$column = isset($row[$column]) ? $row[$column] : null;
            }
            $objects[] = $obj;
        }

        return $objects;
    }

    public static function listColumns()
    {
        return ['id', 'title', 'sysid', 'type', 'type_title',
                'status', 'cmdb_status', 'cmdb_status_title'];
    }

    public static function getDefaultKeyColumnName()
    {
        return 'id';
    }

    public static function addSettingsFormFields(QuickForm $form)
    {
        $form->addElement('text', 'object_type', [
            'label'       => $form->translate('Object Type'),
            'description' => $form->translate(
                'Object type constant, e.g. C__OBJTYPE__SERVER (empty = all types)'
            ),
            'required'    => false,
        ]);

        $form->addElement('select', 'object_status', [
            'label'        => $form->translate('Object Status'),
            'description'  => $form->translate('Filter objects by their CMDB status'),
            'multiOptions' => [
                'all' => $form->translate('All'),
                '2'   => $form->translate('Normal'),
                '3'   => $form->translate('Archived'),
                '4'   => $form->translate('Deleted'),
            ],
            'value'    => 'all',
            'required' => false,
        ]);

        $form->addElement('select', 'language', [
            'label'        => $form->translate('Language'),
            'description'  => $form->translate('Language for i-doit API responses'),
            'multiOptions' => [
                'en' => $form->translate('English'),
                'de' => $form->translate('German'),
            ],
            'value'    => 'en',
            'required' => false,
        ]);
    }
}
