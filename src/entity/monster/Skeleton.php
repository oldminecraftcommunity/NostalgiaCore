<?php
class Skeleton extends Monster{
	const TYPE = MOB_SKELETON;
	function __construct(Level $level, $eid, $class, $type = 0, $data = []){
		$this->setSize(0.6, 1.99);
		parent::__construct($level, $eid, $class, $type, $data);
		$this->setHealth($this->data["Health"] ?? 10, "generic", allowHarm: false);
		$this->setName("Skeleton");
		$this->setSpeed(0.25);
		// vanilla 0.8.1: Skeleton uses the old AI (useNewAi() == 0),
		// ranged attack runs through Skeleton::checkHurtTarget.
	}

	public function getAttackDamage(){
		return 0;
	}

	public $skyCheckCounter = 0;
	public function updateBurning(){
		++$this->skyCheckCounter;
		if($this->skyCheckCounter % 2 != 0 && $this->level->isDay() && $this->getBrightness(1) > 0.5 && !$this->isOnFire()){
			if($this->level->canSeeSky((int) floor($this->x), (int) floor($this->y), (int) floor($this->z))){
				$this->setOnFire(8);
			}
		}
		return false;
	}

	public function updateEntityMovement(){
		$this->updateBurning();
		return parent::updateEntityMovement();
	}

	/**
	 * vanilla Skeleton::checkHurtTarget - shoot an arrow when target is within 10 blocks
	 */
	public function checkHurtTarget($a2, $a3){
		if(!($a2 instanceof Entity)){
			return;
		}
		if($a3 < 10.0){
			$xd = $a2->x - $this->x;
			$zd = $a2->z - $this->z;
			if($this->attackTimeout == 0){
				$posY = $this->y + $this->getEyeHeight() - 0.1;
				$targetHead = $a2->isPlayer() ? 0.12 : $a2->height * 0.85; //vanilla Player::getHeadHeight() = 0.12, Mob::getHeadHeight() = entityHeight * 0.85
				$v9 = (($a2->y + $targetHead) - 0.7) - $posY;
				$v10 = sqrt(($xd * $xd) + ($zd * $zd));
				$this->level->playSound($this->x, $this->y, $this->z, "random.bow", 1.0, 1.0 / (($this->random->nextFloat() * 0.4) + 0.8));
				$d = [
					"x" => $this->x - cos(deg2rad($this->yaw)) * 0.16,
					"y" => $posY,
					"z" => $this->z - sin(deg2rad($this->yaw)) * 0.16,
					"yaw" => $this->yaw,
					"pitch" => $this->pitch
				];
				/**
				 * @var Arrow $arrow
				 */
				$arrow = $this->server->api->entity->add($this->level, ENTITY_OBJECT, OBJECT_ARROW, $d);
				$arrow->shotByEntity = true;
				$arrow->shooterEID = $this->eid;
				$arrow->shoot($xd, $v9 + $v10 * 0.2, $zd, 1.6, 32.0);
				$this->server->api->entity->spawnToAll($arrow);
				$this->attackTimeout = 60;
			}
			$this->_shouldHoldGround = 1;
			$this->yaw = rad2deg(atan2($zd, $xd)) - 90.0;
		}
	}

	public function getDrops(){
		$v4 = $this->random->nextInt(3);
		$v6 = $this->random->nextInt(3);
		return [
			[ARROW, 0, $v4],
			[BONE, 0, $v6]
		];
	}
}
