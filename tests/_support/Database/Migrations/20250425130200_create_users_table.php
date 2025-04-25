<?php
	namespace App\Database\Migrations;

	use CodeIgniter\Database\Migration;

	class CreateUsersTable extends Migration
	{
		public function up()
		{
			$this->forge->addField([
				'u_Id' => [
					'type'           => 'INT',
					'constraint'     => 11,
					'unsigned'       => true,
					'auto_increment' => true,
				],
				'u_Name' => [
					'type'       => 'VARCHAR',
					'constraint' => '100',
					'null'       => false,
				],
				'u_Account' => [
					'type'       => 'VARCHAR',
					'constraint' => '100',
					'null'       => false,
				],
				'u_Password' => [
					'type'       => 'VARCHAR',
					'constraint' => '255',
					'null'       => false,
				],
				'u_r_Id' => [
					'type'       => 'INT',
					'constraint' => 11,
					'unsigned'   => true,
					'null'       => false,
				],
				'u_Verified' => [
					'type'       => 'TINYINT',
					'constraint' => 1,
					'default'    => 0,
				],
				'u_VerifyToken' => [
					'type'       => 'VARCHAR',
					'constraint' => '255',
					'null'       => true,
				],
				'u_VerifyExpires' => [
					'type'       => 'DATETIME',
					'null'       => true,
				],
				'u_Phone' => [
					'type'       => 'VARCHAR',
					'constraint' => '20',
					'null'       => true,
				],
				'u_PostalCode' => [
					'type'       => 'VARCHAR',
					'constraint' => '10',
					'null'       => true,
				],
				'u_Address' => [
					'type'       => 'VARCHAR',
					'constraint' => '255',
					'null'       => true,
				],
				'u_l_Id' => [
					'type'       => 'INT',
					'constraint' => 11,
					'unsigned'   => true,
					'null'       => true,
				],
				'u_ParentId' => [
					'type'       => 'INT',
					'constraint' => 11,
					'unsigned'   => true,
					'null'       => true,
				],
				'u_CanAutoVote' => [
					'type'       => 'TINYINT',
					'constraint' => 1,
					'default'    => 0,
				],
				'u_status' => [
					'type'       => 'TINYINT',
					'constraint' => 1,
					'default'    => 1,
				],
			]);
			$this->forge->addKey('u_Id', true);
			$this->forge->addUniqueKey('u_Account');
			$this->forge->createTable('users');
		}

		public function down()
		{
			$this->forge->dropTable('users');
		}
	} 