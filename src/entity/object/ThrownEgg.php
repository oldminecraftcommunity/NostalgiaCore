<?php
class ThrownEgg extends Projectile{
	const TYPE = OBJECT_EGG;
	
	public function onHit(MovingObjectPosition $hitResult){
		if($hitResult->typeOfHit == 1){
			$hitResult->entityHit->harm(0, $this->eid);
		}
		//Vanilla 0.8.1 spawns the chicken only on the client (level->isClient) as a local prediction,
		//so the server must not create an authoritative chicken entity here.
		$this->close();
	}

}