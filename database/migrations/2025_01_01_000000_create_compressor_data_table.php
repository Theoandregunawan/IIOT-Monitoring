<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCompressorDataTable extends Migration
{
    public function up()
    {
        Schema::create('compressor_data', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->tinyInteger('compressor_id')->unsigned();
            $table->dateTime('ts');
            $table->double('pressure');
            $table->double('roc')->nullable();
            $table->double('dev')->nullable();
            $table->double('anomaly_score')->nullable();
            $table->tinyInteger('status_cm')->default(0);
            $table->boolean('label_anomaly')->nullable();
            // created_at default handled by DB in prior SQL Server script;
            // Laravel timestamps can be disabled in model and not used here.
        });

        // optional indexes
        Schema::table('compressor_data', function (Blueprint $table) {
            $table->index('ts');
            $table->index(['compressor_id','ts']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('compressor_data');
    }
}
