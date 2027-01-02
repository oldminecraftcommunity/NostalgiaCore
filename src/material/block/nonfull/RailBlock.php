<?php
require_once("RailBaseBlock.php");
class RailBlock extends RailBaseBlock{
	public static $blockID;
	public function __construct($meta = 0){
		parent::__construct(RAIL, $meta, "Rail");
		$this->hardness = 0.7*5;
		$this->breakTime = 0.7;
		$this->isFullBlock = false;		
		$this->isSolid = false;
		$this->material = Material::$decoration;
	}
	
	public static function updateState(Level $level, $x, $y, $z, $a6, $a7, $a8){
		if($a8 > 0 && StaticBlock::getBlock($a8)::isSignalSource()){
			$v15 = (new RailLogic($level, $x, $y, $z))->countPotentialConnections();
			if($v15 == 3){
				static::updateDir($level, $x, $y, $z, false);
			}
		}
	}
	
}
