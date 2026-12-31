<?php

class SpawnEggItem extends Item{
	public function __construct($meta = 0, $count = 1){
		parent::__construct(SPAWN_EGG, $meta, $count, "Spawn Egg");
		$this->meta = $meta;
		$this->isActivable = true;
	}
	
	public function onActivate(Level $level, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		$mobb = MobFactory::getStaticTestMob($this->meta, $level);
		if(!$mobb || $mobb->getCreatureBaseType() != 2){
			return true;
		}
		$mob = MobFactory::CreateMob($this->meta, $level);
		if($mob){
			$mob->moveTo($block->x + 0.5, $block->y, $block->z + 0.5, $level->random->nextFloat() * 360.0, 0.0);
			MobSpawner::finalizeMobSettings($mob, $level, 0.0, 0.0, 0.0);
			$level->addEntity($mob);
			$player->consumeSingleItem();
		}
		return true;
	}
}