<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateInventoryLogs extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'il_Id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'il_p_Id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'comment' => '產品ID'
            ],
            'il_Type' => [
                'type' => 'tinyint',
                'null' => false,
                'comment' => '異動類型(1:入庫、2:出庫、3:直接修改)'
            ],
            'il_Qty' => [
                'type' => 'INT',
                'constraint' => 11,
                'null' => false,
                'comment' => '異動數量'
            ],
            'il_BeforeQty' => [
                'type' => 'INT',
                'constraint' => 11,
                'null' => false,
                'comment' => '異動前數量'
            ],
            'il_CreatedBy' => [
                'type' => 'INT',
                'constraint' => 50,
                'null' => true,
                'comment' => '建立者'
            ],
            'il_CreatedAt' => [
                'type' => 'DATETIME',
                'null' => true,
                'default' => null,
                'comment' => '建立時間'
            ],
            'il_Memo' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => true,
                'comment' => '備註'
            ]
        ]);

        $this->forge->addKey('il_Id', true);
        
        // 建立外鍵關聯
        $this->forge->addForeignKey('il_p_Id', 'products', 'p_Id', 'CASCADE', 'CASCADE');
        
        $this->forge->createTable('inventory_logs');
    }

    public function down()
    {
        $this->forge->dropTable('inventory_logs');
    }
}
