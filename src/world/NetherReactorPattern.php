<?php

class NetherReactorPattern
{
	public $pattern = [];
	public function __construct(){
		$gold = GOLD_BLOCK;
		$stone = STONE_BRICK;
		$reactor = NETHER_REACTOR;
		$pattern = array_fill(0, 27, 0);
		$pattern[1] = $stone;
		$pattern[3] = $stone;
		$pattern[4] = $stone;
		$pattern[5] = $stone;
		$pattern[7] = $stone;
		$pattern[9] = $stone;
		$pattern[11] = $stone;
		$pattern[15] = $stone;
		$pattern[17] = $stone;
		$pattern[19] = $stone;
		$pattern[21] = $stone;
		$pattern[22] = $stone;
		$pattern[23] = $stone;
		$pattern[25] = $stone;
		$pattern[0] = $gold;
		$pattern[2] = $gold;
		$pattern[6] = $gold;
		$pattern[8] = $gold;
		$pattern[13] = $reactor;
		for($x = 0; $x < 3; ++$x){
			for($y = 0; $y < 3; ++$y){
				for($z = 0; $z < 3; ++$z){
					$this->setTileAt($x, $y, $z, $pattern[$x * 9 + $y * 3 + $z]);
				}
			}
		}
	}
	public function getTileAt($x, $y, $z){
		return $this->pattern[9 * $x + 3 * $y + $z];
	}
	public function setTileAt($x, $y, $z, $id){
		$this->pattern[9 * $x + 3 * $y + $z] = $id;
	}
}
