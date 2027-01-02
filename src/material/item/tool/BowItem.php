<?php

class BowItem extends Item{
	public function __construct($meta = 0, $count = 1){
		parent::__construct(BOW, $meta, $count, "Bow");
	}
	public function isTool(){ //it is tool too
		return true;
	}
	public function getMaxUseDuration(){
		return 72000;
	}
	public function _getLaunchPower($a2){
		$v2 = $this->getMaxUseDuration() - $a2;
		$f = $v2 / 20.0;
		$p = ($f + $f + $f * $f) / 3.0;
		return $p <= 1.0 ? $p : 1.0;
	}
	public function releaseUsing(Level $level, Player $player, $a5){
		$lp = $this->_getLaunchPower($a5);
		if($lp < 0.1) return;
		if(($player->gamemode & 0x01) == 0){
			$held = $player->getHeldItem();
			if($held instanceof Item && $held->getID() === BOW){
				$held->hurtAndBreak(1, $player);
				if($held->count <= 0){
					$player->setSlot($player->slot, BlockAPI::getItem(AIR, 0, 0), false);
				}
			}
			$player->removeItem(ARROW, 0, 1, send: true);
		}
		$api = ServerAPI::request()->api->entity;
		$e = $api->add($level, ENTITY_OBJECT, OBJECT_ARROW, ["shooter" => $player->entity->eid]);
		$e->x = $player->entity->x;
		$e->y = $player->entity->y + $player->entity->getEyeHeight();
		$e->z = $player->entity->z;
		$e->yaw = $player->entity->yaw;
		$e->pitch = $player->entity->pitch;
		$v10 = deg2rad($e->yaw);
		$v11 = cos($v10);
		$v15 = sin($v10);
		$e->x -= $v11 * 0.16;
		$e->y -= 0.1;
		$e->z -= $v15 * 0.16;
		$e->setPos($e->x, $e->y, $e->z);
		$v19 = ($e->pitch / 180) * M_PI;
		$v20 = cos($v19);
		$e->speedX = -($v15 * $v20);
		$e->speedZ = $v11 * $v20;
		$e->speedY = -sin($v19);
		$e->shoot($e->speedX, $e->speedY, $e->speedZ, ($lp * 2) * 1.5, 1.0);
		if($lp == 1){
			$e->criticial = true;
		}
		$api->spawnToAll($e);
	}
}
