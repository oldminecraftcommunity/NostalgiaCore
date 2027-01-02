<?php

class MobFactory{
	public static function getMobClass($type){
		$entry = EntityRegistry::$entityList->getEntityFromTypeAndClass($type, ENTITY_MOB);
		return $entry instanceof PropertyEntity ? $entry->getEntityName() : null;
	}

	public static function CreateMob($type, Level $level, $eid = null){
		$class = self::getMobClass($type);
		if($class === null) return null;
		if($eid === null){
			$eid = ServerAPI::request()->api->entity->getNextEID();
		}
		return new $class($level, $eid, ENTITY_MOB, $type, []);
	}

	public static function GetMobNameID($type){
		$class = self::getMobClass($type);
		return $class === null ? "" : "entity." . $class;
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
