<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLocationsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'l_Id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'l_Name' => [
                'type'       => 'VARCHAR',
                'constraint' => '100',
                'null'       => false,
            ],
        ]);
        $this->forge->addKey('l_Id', true);
        $this->forge->createTable('locations');

        // 插入預設據點資料
        $this->db->table('locations')->insert([
            'l_Id'   => 1,
            'l_Name' => '測試據點',
        ]);
    }

    public function down()
    {
        $this->forge->dropTable('locations');
    }
} 