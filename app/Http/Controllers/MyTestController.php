<?php

namespace App\Http\Controllers;

use App\Services\FirebaseService;
use Illuminate\Http\Request;

class MyTestController extends Controller
{
    public function index(){
//        $service=new FirebaseService();
//        $res=$service->send(
//            "46c91f4e0d0a034d7e30f1ab22d56352168c133c87573a7957b3d2334cadc0ea",
//            "Sts",
//            "salamm kuryer",
//            31
//        );
        app(\App\Services\NotificationService::class)->sendToUsers(
            [88],
            'Sifariş teyin olundu',
            "Salam kuryer",
            1
        );
        dd("dd");
    }
}
