<?php

use \Bitrix\Main\Engine\Contract\Controllerable;
use \Bitrix\Crm\ContactTable;
use \Bitrix\Crm\CompanyTable;
use \Bitrix\Crm\FieldMultiTable;
use \Bitrix\Crm\EntityRequisite;


if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

CModule::IncludeModule('crm');

class CrmDuplicate extends CBitrixComponent implements Controllerable
{
    public function configureActions()
    {
        return [
            'checker' => [
                'prefilters' => [],
            ],
        ];
    }


    private function setInnLead( int $idLead, int $inn ){
        if( !$inn || !$idLead ){
            return;
        }
        $requisite = new \Bitrix\Crm\EntityRequisite();
        $updateResult = $requisite->update(
            $idLead,
            ['RQ_INN' => $inn]
        );
        if ($updateResult->isSuccess()) {
            echo 'EDD';
        }else{
            $addResult = $requisite->add([
                'ENTITY_ID' => $idLead,
                'ENTITY_TYPE_ID' => \CCrmOwnerType::Lead,
                'PRESET_ID' => 1,
                'NAME' => 'Основные реквизиты лида',
                'ACTIVE' => 'Y',
                'SORT' => 500,
                'RQ_INN' => $inn
            ]);
            if ($addResult->isSuccess()) {
                echo 'ADD';
            }
        }
    }

    private function getInnCompaty( int $idCompany ){
        $requisite = new EntityRequisite();
        $requisiteList = $requisite->getList([
            'filter' => [
                'ENTITY_ID' => $idCompany,
                'ENTITY_TYPE_ID' => \CCrmOwnerType::Company,
                'ACTIVE' => 'Y',
            ],
            'select' =>[ 'RQ_INN' ],
        ])->fetch();

        return $requisiteList['RQ_INN'];
    }

    private function getFieldMultLead( int $idLead ){
        $arRes = [];
        $res = FieldMultiTable::getList( [
            'select' => [ 'TYPE_ID', 'VALUE' ],
            'filter' => [
                'ENTITY_ID' => 'LEAD',
                'ELEMENT_ID' => $idLead,
                'TYPE_ID' => ['PHONE', 'EMAIL']
            ],
        ] );
        $arr = $res->fetchALL();
        foreach( $arr as $v ){
            if( !strlen( $v['VALUE'] ) ){
                continue;
            }
            $arRes[$v['TYPE_ID']][] = $v['VALUE'];
        }
        $arRes['LEAD_ID'] = $idLead;
        return $arRes;
    }

    private function getInfo( $arPar ){
        $arRes = [];
        $arVar = [];
        if( !empty( $arPar['PHONE'] ) ){
            $arVar = array_merge( $arVar, $arPar['PHONE'] );
        }
        if( !empty( $arPar['EMAIL'] ) ){
            $arVar = array_merge( $arVar, $arPar['EMAIL'] );
        }

        $res = FieldMultiTable::getList( [
            'select' => [ 'ID', 'ELEMENT_ID', 'ENTITY_ID', 'TYPE_ID', 'VALUE' ],
            'filter' => [
                'ENTITY_ID' => [ 'CONTACT', 'COMPANY' ],
                'TYPE_ID' => [ 'PHONE', 'EMAIL' ],
                'VALUE'   => $arVar
            ],
        ] );
        $arr = $res->fetchALL();
        foreach( $arr as $v ){
            if( !strlen( $v['VALUE'] ) ){
                continue;
            }
            if( $v['ENTITY_ID'] == 'CONTACT' ){
                $obInfoEl = ContactTable::getByID( $v['ELEMENT_ID'] );
                $resInfoEl = $obInfoEl->fetch();
                $v['NAME'] = $resInfoEl['FULL_NAME'];
            }elseif( $v['ENTITY_ID'] == 'COMPANY' ){
                $obInfoEl = CompanyTable::getByID( $v['ELEMENT_ID'] );
                $resInfoEl = $obInfoEl->fetch();
                $v['NAME'] = $resInfoEl['TITLE'];
                $v['INN'] = $this->getInn( $v['ELEMENT_ID'] );
            }

            $arRes[] = $v;
        }
        return $arRes;
    }

    public function checkerAction( int $idLead ){
        if( !$idLead ){
            return [
                'status' => false,
            ];
        }
        $arRes['LEAD'] = $this->getFieldMultLead( $idLead );
        $arInfo = $this->getInfo( $arRes['LEAD'] );
        if( !empty( $arInfo ) ){
            $arRes['INFO'] = $arInfo;
        }
        return $arRes;
    }


}