<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */


$routes->group('api', ['namespace' => 'App\Controllers\Api'], static function ($routes) {
    // 認證相關路由
    $routes->group('auth', static function ($routes) {
        $routes->get('verify-reset/(:segment)', 'AuthController::verifyResetToken/$1');
        $routes->post('login', 'AuthController::login'); // 前台登入
        $routes->post('login-backend', 'AuthController::login_backend'); // 後台登入
        $routes->post('login-autoVote', 'AuthController::login_autoVote'); // E股投登入
        $routes->post('resend-verification', 'AuthController::resendVerification');
        $routes->post('register', 'UserController::create'); // 註冊
        $routes->post('request-reset', 'AuthController::requestPasswordReset'); // 忘記密碼
        $routes->post('reset-password/(:segment)', 'AuthController::resetPassword/$1'); // 重設密碼
        $routes->get('verify-email/(:segment)', 'AuthController::verifyEmail/$1');
        $routes->post('refresh-token', 'AuthController::refreshToken'); // 刷新 JWT Token
    });

    // 管理端路由
    $routes->group('admin', ['filter' => ['auth', 'featureAuth']], static function ($routes) {
        // 據點管理
        $routes->group('locations', static function ($routes) {
            $routes->get('/', 'LocationController::index');
            $routes->post('/', 'LocationController::create');
            $routes->get('(:num)', 'LocationController::detail/$1');
            $routes->post('(:num)', 'LocationController::edit/$1');
            $routes->delete('(:num)', 'LocationController::delete/$1');
        });

        // 會員管理
        $routes->group('users', static function ($routes) {
            $routes->get('/', 'UserController::index'); // 列表
            $routes->get('options', 'UserController::getOptions');
            $routes->get('(:num)', 'UserController::detail/$1'); // 詳細
            $routes->get('groupOptions', 'UserController::getGroupAccountOptions'); // 取得群組帳號選項
            $routes->post('/', 'UserController::create'); // 新增
            $routes->put('(:num)', 'UserController::edit/$1'); // 修改
            $routes->delete('(:num)', 'UserController::delete/$1');
            $routes->post('reset-password', 'AuthController::resetPassword_backend'); // 重設密碼
            $routes->post('verify-account/(:num)', 'UserController::verifyAccount/$1'); // 驗證帳號
        });

        // 子帳號
        $routes->group('subAccount', static function ($routes) {
            $routes->get('(:num)', 'SubAccountController::index_backend/$1');
            $routes->get('detail/(:num)', 'SubAccountController::detail_Admin/$1');
            $routes->put('(:num)', 'SubAccountController::edit_admin/$1');
            $routes->post('(:num)', 'SubAccountController::create_backend/$1');
        });

        // 最新消息
        $routes->group('news', static function ($routes) {
            $routes->get('(:num)', 'NewsController::detail/$1');
            $routes->post('/', 'NewsController::create');
            $routes->put('(:num)', 'NewsController::edit/$1');
            $routes->delete('(:num)', 'NewsController::delete/$1');
        });

        // 常見問題
        $routes->group('qa', static function ($routes) {
            $routes->get('(:num)', 'QAController::detail/$1');
            $routes->post('/', 'QAController::create');
            $routes->put('(:num)', 'QAController::edit/$1');
            $routes->delete('(:num)', 'QAController::delete/$1');
        });

        // 進貨作業
        $routes->group('purchase', static function ($routes) {
            $routes->get('/', 'PurchaseController::index');
            $routes->get('(:num)', 'PurchaseController::detail/$1'); // 詳細
            $routes->post('/', 'PurchaseController::create'); // 新增
            $routes->put('(:num)', 'PurchaseController::edit/$1'); // 修改
            $routes->delete('(:num)', 'PurchaseController::delete/$1'); // 刪除
        });

        // 倉庫管理
        $routes->group('product', static function ($routes) {
            $routes->get('/', 'ProductController::index');
            $routes->get('(:num)', 'ProductController::detail/$1');
            $routes->get('inventory-logs', 'ProductController::inventoryLogs');
            $routes->post('/', 'ProductController::create');
            $routes->post('(:num)', 'ProductController::edit/$1');
            $routes->delete('(:num)', 'ProductController::delete/$1');
        });

        // 出貨作業
        $routes->group('shipment', static function ($routes) {
            $routes->get('/', 'ShipmentController::index'); // 列表
            $routes->get('(:num)', 'ShipmentController::detail/$1'); // 詳細
            $routes->get('order-summary/(:num)', 'ShipmentController::getOrderSummary/$1'); // 取得用戶的委託紀念品統計
            $routes->get('export/(:num)', 'ShipmentController::export/$1'); // 匯出
            $routes->get('stock-list', 'ShipmentController::getStockList'); // 取得股東會列表
            $routes->post('create-location', 'ShipmentController::createLocation'); // 新增據點出貨
            $routes->post('create-member', 'ShipmentController::createMember'); // 新增會員出貨
            $routes->post('orders', 'ShipmentController::getShippableUsers'); // 取得可出貨會員列表
            $routes->post('get-location-list', 'ShipmentController::getShippableLocations'); // 取得據點出貨列表
            $routes->put('(:num)', 'ShipmentController::edit/$1');
            $routes->delete('(:num)', 'ShipmentController::delete/$1');
        });

        // 權限管理
        $routes->group('permission', static function ($routes) {
            $routes->get('/', 'AuthController::getFeatures'); // 取得所有功能
            $routes->get('(:num)', 'AuthController::getRoleFeatures/$1'); // 取得角色功能權限
            $routes->put('(:num)', 'AuthController::updateRoleFeatures/$1'); // 更新角色功能權限
        });

        // 股東會資訊
        $routes->group('stock', static function ($routes) {
            $routes->post('/', 'StockholderGiftsController::create');
            $routes->get('/', 'StockholderGiftsController::autoGetStockholders'); // 自動抓取股東會資訊
            $routes->put('/', 'StockholderGiftsController::updateInfo');
            $routes->get('index', 'StockholderGiftsController::index_backend'); // 列表
            $routes->get('import', 'StockholderGiftsController::importStockholders'); // 匯入股東會資料
            $routes->post('delete-vote-images/(:num)', 'StockholderGiftsController::deleteOldImages/$1'); // 刪除舊圖
        });

        // 電子投票
        $routes->group('evote', static function ($routes) {
            $routes->get('pending-votes/(:num)', 'EVoteController::getUserPendingVotes/$1'); // 查看特定用戶尚未投票的列表			
        });

        // 訂單管理
        $routes->group('orders', static function ($routes) {
            $routes->get('/', 'OrderController::index_confirmLOA'); // 委託書確認列表
            $routes->get('index', 'OrderController::index_admin'); // 列表
            $routes->post('/', 'OrderController::submit'); // 委託書確認送出
            $routes->put('/', 'OrderController::selfPickup'); // 自行領取
            $routes->put('pending', 'OrderController::pending'); // 待出貨
            $routes->put('repeatPickup', 'OrderController::repeatPickup'); // 重複領取
            $routes->delete('(:num)', 'OrderController::delete/$1'); // 刪除
        });
    });

    // 客戶端路由
    $routes->group('client', ['filter' => 'auth'], static function ($routes) {
        // 使用者管理
        $routes->group('users', static function ($routes) {
            $routes->get('/', 'UserController::getProfile');
            $routes->post('edit', 'UserController::editProfile');
            $routes->post('change-password', 'UserController::changePassword');
        });

        // 股東會資訊
        $routes->group('stockholderGifts', static function ($routes) {
            $routes->get('(:num)', 'StockholderGiftsController::detail/$1');
            $routes->put('(:num)', 'StockholderGiftsController::edit/$1');
            $routes->delete('(:num)', 'StockholderGiftsController::delete/$1');
        });

        // 子帳號
        $routes->group('subAccount', static function ($routes) {
            $routes->get('/', 'SubAccountController::index'); // 列表
            $routes->get('(:num)', 'SubAccountController::detail_Client/$1'); // 詳細
            $routes->post('/', 'SubAccountController::create');
            $routes->post('upload/(:num)', 'SubAccountController::upload/$1');
            $routes->put('(:num)', 'SubAccountController::edit/$1');
            $routes->delete('(:num)', 'SubAccountController::delete/$1');
        });

        // 委託
        $routes->group('orders', static function ($routes) {
            $routes->get('/', 'OrderController::index'); // 列表
            $routes->get('detail', 'OrderController::detail');
            $routes->get('conditions', 'OrderController::getConditions');
            $routes->get('confirm', 'OrderController::confirmOrder'); // 確認委託
            $routes->get('confirm-all', 'OrderController::confirmAllOrder'); // 確認全部委託
            $routes->post('submit', 'OrderController::submitOrder'); // 送出委託
            $routes->post('upload', 'OrderController::uploadVoteImg'); // 上傳電投圖
            $routes->put('(:num)', 'OrderController::edit/$1');
            $routes->delete('(:num)', 'OrderController::delete/$1');
        });

        // 我的出貨單
        $routes->group('myShipment', static function ($routes) {
            $routes->get('/', 'ShipmentController::getMyShipmentList');
            $routes->get('(:num)', 'ShipmentController::detail/$1');
        });
    });

    // E股投路由
    $routes->group('autoVote', ['filter' => 'auth'], static function ($routes) {
        $routes->get('(:num)', 'EVoteController::getUserPendingVotes/$1'); // 取得子帳號資訊
        $routes->post('/', 'EVoteController::uploadVoteImg'); // 投票圖片上傳
        $routes->get('rename','EVoteController::renameVoteImg'); // 重新命名圖片 (臨時)
    });

    // 公開路由
    $routes->get('check-account', 'UserController::checkAccount');  // 檢查帳號重複
    $routes->get('stockholder-gifts', 'StockholderGiftsController::index'); // 股東會資訊列表
    $routes->get('history', 'StockholderGiftsController::getHistoricalGifts'); // 歷年紀念品
    $routes->get('options', 'StockholderGiftsController::getOptions'); // 股東會資訊搜尋選項
    $routes->get('news', 'NewsController::index'); // 最新消息列表
    $routes->get('locationOptions', 'LocationController::getOptions'); // 營業據點選單
    $routes->get('qa', 'QAController::index'); // 常見問題列表
    $routes->get('locations', 'LocationController::index'); // 據點列表
    $routes->get('stockOpions', 'StockholderGiftsController::getSGOptions'); // 股東會選項
    $routes->get('productOptions/(:num)', 'ProductController::getProductOptions/$1'); // 紀念品選項
	$routes->get('export-votes/(:num)', 'StockholderGiftsController::exportVotes/$1'); // 匯出電投單
	$routes->get('show-votes/(:segment)', 'StockholderGiftsController::show/$1'); // 匯出電投單
});
