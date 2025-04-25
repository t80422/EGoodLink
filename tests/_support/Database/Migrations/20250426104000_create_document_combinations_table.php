<?php

namespace Tests\Support\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateDocumentCombinationsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'dc_Id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'dc_sg_Id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => false,
            ],
            'dc_d_Id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => false,
            ],
            'dc_Sequence' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => false,
            ],
        ]);
        
        $this->forge->addKey('dc_Id', true);
        $this->forge->addForeignKey('dc_sg_Id', 'stockholder_gifts', 'sg_Id');
        $this->forge->addForeignKey('dc_d_Id', 'documents', 'd_Id');
        $this->forge->createTable('document_combinations');
    }

    public function down()
    {
        $this->forge->dropTable('document_combinations');
    }
} 