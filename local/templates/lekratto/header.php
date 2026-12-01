<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
use Bitrix\Main\Page\Asset;
Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . '/template_styles.css');
Asset::getInstance()->addJs(SITE_TEMPLATE_PATH . '/assets/store.js');
?><!doctype html>
<html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?php $APPLICATION->ShowTitle(); ?></title><?php $APPLICATION->ShowHead(); ?></head><body><?php $APPLICATION->ShowPanel(); ?>
<?php require __DIR__ . '/partials/header.php'; ?>
<main class="lk-shell lk-main" id="main">
