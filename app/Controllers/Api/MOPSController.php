<?php

namespace App\Controllers\Api;

use App\Libraries\MOPSScraperService;
use Exception;

class MOPSController extends BaseApiController
{
    private $msSer;

    public function __construct()
    {
        $this->msSer = new MOPSScraperService();
    }

    public function fetchRSS()
    {
        try {
            $rssItems = $this->msSer->fetchStockholderMeetings();
			return $this->successResponse('', $rssItems);
        } catch (Exception $e) {
            return $this->errorResponse('fetchRSS 失敗', $e);
        }
    }
}
