<?php

namespace App\Jobs;

use App\Models\User;
use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    protected $user;
    protected $order;

    public function __construct(User $user, Order $order)
    {
        $this->user = $user;
        $this->order = $order;
    }

    public function handle()
    {
        Log::info("جاري إرسال إشعار للمستخدم #{$this->user->id} للطلب رقم #{$this->order->id}");
        
        // هنا يمكنك إضافة كود حقيقي لإرسال إشعار (SMS, Email, Push Notification)
        
        sleep(1); // محاكاة وقت المعالجة
        
        Log::info("تم إرسال الإشعار بنجاح للمستخدم #{$this->user->id}");
    }
}