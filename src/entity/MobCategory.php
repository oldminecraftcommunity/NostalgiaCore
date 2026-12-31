<?php

class MobCategory{
	public static $monster, $creature, $waterCreature;
	public static $values = [];
	public static $numValues = 3;
	
	public $id;
	public $minCountInChunkMaybe;
	public $maxCountInChunkMaybe;
	public $material;
	public $field_10;
	
	public function __construct($id, $minCnt, $maxCnt, $f10){
		$this->id = $id;
		$this->minCountInChunkMaybe = $minCnt;
		$this->maxCountInChunkMaybe = $maxCnt;
		$this->material = null;
		$this->field_10 = $f10;
	}
	
	public static function initMobCategories(){
		if(self::$monster !== null){
			return;
		}
		self::$monster = new MobCategory(1, 10, 20, 0);
		self::$creature = new MobCategory(2, 10, 15, 1);
		self::$waterCreature = new MobCategory(3, 5, 10, 1);
		self::$values = [self::$monster, self::$creature, self::$waterCreature];
		self::$monster->material = Material::$air;
		self::$creature->material = Material::$air;
		self::$waterCreature->material = Material::$water;
	}
}
