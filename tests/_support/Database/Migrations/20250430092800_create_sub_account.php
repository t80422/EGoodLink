<?php

namespace Tests\Support\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSubAccountsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'sa_Id'     => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'sa_Name'   => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => false,
            ],
            'sa_u_Id'    => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => false,
            ],
        ]);

        $this->forge->addKey('sa_Id', true);
        $this->forge->addForeignKey('sa_u_Id', 'users', 'u_Id');
        $this->forge->createTable('sub_accounts');
    }

    public function down()
    {
        $this->forge->dropTable('sub_accounts');
    }
}