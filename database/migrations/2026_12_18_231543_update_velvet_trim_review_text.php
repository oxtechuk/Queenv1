<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Only rewrites the review if it still has the original wording, keeping its dates as they are.
        DB::table('reviews')
            ->where('body', 'حواف المخمل الأسود مع الموكا عطت العباية فخامة مو طبيعية، والشحن وصلني ثاني يوم بـ 20 درهم بس.')
            ->update(['body' => 'حواف المخمل الأسود مع البني المشجر عطت العباية فخامة مو طبيعية، والشحن وصلني ثاني يوم بـ 20 درهم بس.']);
    }
};
