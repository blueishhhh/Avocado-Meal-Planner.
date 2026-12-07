<?php

namespace App\Jobs;

use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerateInvoiceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    protected $order;

    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    public function handle()
    {
        // محاكاة إصدار فاتورة PDF
        Log::info("جاري إنشاء الفاتورة للطلب رقم #{$this->order->id}");
        
        // هنا يمكنك إضافة كود حقيقي لإنشاء PDF
        
        sleep(2); // محاكاة وقت المعالجة
        
        Log::info("تم إنشاء الفاتورة بنجاح للطلب رقم #{$this->order->id}");
    }
}