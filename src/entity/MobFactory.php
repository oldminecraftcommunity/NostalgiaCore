<?php

class MobFactory{
	public static function CreateMob($type, Level $level, $eid = null){
		if($eid === null){
			$eid = ServerAPI::request()->api->entity->getNextEID();
		}
		$v3 = null;
		switch($type){
			case 10:
				$v3 = new Chicken($level, $eid, ENTITY_MOB, $type, []);
				break;
			case 11:
				$v3 = new Cow($level, $eid, ENTITY_MOB, $type, []);
				break;
			case 12:
				$v3 = new Pig($level, $eid, ENTITY_MOB, $type, []);
				break;
			case 13:
				$v3 = new Sheep($level, $eid, ENTITY_MOB, $type, []);
				break;
			case 32:
				$v3 = new Zombie($level, $eid, ENTITY_MOB, $type, []);
				break;
			case 33:
				$v3 = new Creeper($level, $eid, ENTITY_MOB, $type, []);
				break;
			case 34:
				$v3 = new Skeleton($level, $eid, ENTITY_MOB, $type, []);
				break;
			case 35:
				$v3 = new Spider($level, $eid, ENTITY_MOB, $type, []);
				break;
			case 36:
				$v3 = new PigZombie($level, $eid, ENTITY_MOB, $type, []);
				break;
			default:
				$v3 = null;
				break;
		}
		return $v3;
	}
	
	public static function GetMobNameID($type){
		switch($type){
			case 10:
				return "entity.Chicken";
			case 11:
				return "entity.Cow";
			case 12:
				return "entity.Pig";
			case 13:
				return "entity.Sheep";
			case 32:
				return "entity.Zombie";
			case 33:
				return "entity.Creeper";
			case 34:
				return "entity.Skeleton";
			case 35:
				return "entity.Spider";
			case 36:
				return "entity.PigZombie";
			default:
				return "";
		}
	}
	
	public static function getStaticTestMob($a2, $a3){
		static $mobs = [], $lastLevel = null;
		if($a2 == 0 || $a3 === null){
			$mobs = [];
			$lastLevel = null;
			return null;
		}
		if($lastLevel !== $a3){
			$mobs = [];
			$lastLevel = $a3;
		}
		if(!array_key_exists($a2, $mobs)){
			$mobs[$a2] = self::CreateMob($a2, $a3, 0);
		}
		return $mobs[$a2];
	}
}
