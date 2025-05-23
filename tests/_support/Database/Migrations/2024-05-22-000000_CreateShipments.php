<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateShipments extends Migration
{
    public function up()
    {
        $this->forge->addField([
            's_Id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            's_Number' => [
                'type' => 'VARCHAR',
                'constraint' => 20,
                'null' => false,
                'comment' => '出貨單號 (YYYYMMDD + 3位數流水號)'
            ],
            's_Date' => [
                'type' => 'DATE',
                'null' => false,
                'comment' => '出貨日期'
            ],
            's_Memo' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => true,
                'comment' => '備註'
            ],
            's_CreatedAt' => [
                'type' => 'DATETIME',
                'null' => true,
                'default' => null,
                'comment' => '建立時間'
            ]
        ]);

        $this->forge->addKey('s_Id', true);
        $this->forge->addUniqueKey('s_Number', 'uk_shipments_number');
        $this->forge->createTable('shipments');
    }

    public function down()
    {
        $this->forge->dropTable('shipments');
    }
}
