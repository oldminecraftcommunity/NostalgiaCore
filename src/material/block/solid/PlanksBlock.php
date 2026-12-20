<?php

class PlanksBlock extends SolidBlock{
	public static $blockID;
	public static $names = [
		WoodBlock::OAK => "Oak Wooden Planks",
		WoodBlock::SPRUCE => "Spruce Wooden Planks",
		WoodBlock::BIRCH => "Birch Wooden Planks",
		WoodBlock::JUNGLE => "Jungle Wooden Planks",
	];
	public function __construct($meta = 0){
		parent::__construct(PLANKS, $meta, "Wooden Planks");
		
		$this->name = static::$names[$this->meta & 0x03] ?? "Wooden Planks";
		$this->hardness = 15;
		$this->breakTime = 2;
		$this->material = Material::$wood;
		$this->lightBlock = 255;
	}
	
}