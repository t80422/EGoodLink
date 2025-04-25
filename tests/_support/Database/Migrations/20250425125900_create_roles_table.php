<?php
	namespace App\Database\Migrations;

	use CodeIgniter\Database\Migration;

	class CreateRolesTable extends Migration
	{
		public function up()
		{
			$this->forge->addField([
				'r_Id' => [
					'type'           => 'INT',
					'constraint'     => 11,
					'unsigned'       => true,
					'auto_increment' => true,
				],
				'r_Name' => [
					'type'       => 'VARCHAR',
					'constraint' => '50',
					'null'       => false,
				],
			]);
			$this->forge->addKey('r_Id', true);
			$this->forge->createTable('roles');
		}

		public function down()
		{
			$this->forge->dropTable('roles');
		}
	} 