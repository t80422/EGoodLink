<?php

namespace Tests\Support\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateStockholderGiftsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'sg_Id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'sg_StockCode' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
                'null'       => false,
            ],
            'sg_StockName' => [
                'type'       => 'VARCHAR',
                'constraint' => '100',
                'null'       => false,
            ],
            'sg_MeetingType' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
            ],
            'sg_MeetingDate' => [
                'type' => 'DATE',
                'null' => false,
            ],
            'sg_MarketType' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => null,
            ],
            'sg_GiftStatus' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
            ],
            'sg_VotingDateStart' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'sg_VotingDateEnd' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'sg_UpdatedAt' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'sg_LOA' => [
                'type' => 'boolean',
                'default' => false,
            ],
            'sg_DeadlineDate' => [
                'type' => 'DATE',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('sg_Id', true);
        $this->forge->createTable('stockholder_gifts');
    }

    public function down()
    {
        $this->forge->dropTable('stockholder_gifts');
    }
} 