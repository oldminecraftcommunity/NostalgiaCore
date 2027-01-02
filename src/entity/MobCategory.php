<?php

class MobCategory{
	public static $monster, $creature, $waterCreature;
	public static $values = [];

	public $mobClass;
	public $minCountInChunkMaybe;
	public $maxCountInChunkMaybe;
	public $material;
	public $friendly;

	public function __construct($mobClass, $minCnt, $maxCnt, $friendly){
		$this->mobClass = $mobClass;
		$this->minCountInChunkMaybe = $minCnt;
		$this->maxCountInChunkMaybe = $maxCnt;
		$this->material = null;
		$this->friendly = $friendly;
	}
	
	public static function initMobCategories(){
		if(self::$monster !== null){
			return;
		}
		self::$monster = new MobCategory(Monster::class, 10, 20, false);
		self::$creature = new MobCategory(Animal::class, 10, 15, true);
		// No aquatic mobs are registered in this version.
		self::$waterCreature = new MobCategory(null, 5, 10, true);
		self::$values = [self::$monster, self::$creature, self::$waterCreature];
		self::$monster->material = Material::$air;
		self::$creature->material = Material::$air;
		self::$waterCreature->material = Material::$water;
	}
}
