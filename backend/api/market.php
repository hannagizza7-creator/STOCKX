<?php
require '_bootstrap.php';require_once __DIR__.'/../services/MarketService.php';
respond(['success'=>true,'mode'=>'seed-demo-prices','stocks'=>MarketService::all()]);