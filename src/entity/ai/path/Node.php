<?php

class Node
{
	public $xCoord, $yCoord, $zCoord;
	public $nodeHash;
	public $nodePositionInHeapMaybe;
	public $field_14;
	public $field_18;
	public $nodeCost;
	public $field_20;
	public $field_24, $field_25, $field_26, $field_27;

	public function __construct($x, $y, $z){
		$this->xCoord = $x;
		$this->yCoord = $y;
		$this->zCoord = $z;
		$this->nodeHash = Node::createHash($x, $y, $z);
		$this->_init();
	}

	public function _init(){
		$this->nodePositionInHeapMaybe = -1;
		$this->field_24 = 0;
		// vanilla field_20 = 0 is a null pointer in C++
		$this->field_20 = null;
	}

	public static function createHash($x, $y, $z){
		$v3 = $x & 0x7FFF;
		$v4 = $x & 0x80000000;
		$v5 = ($y & 0xFF) | ($v3 << 8) | ($z << 24);
		if($z >= 0){
			$v6 = 0;
		}else{
			$v6 = 0x8000;
		}
		return ($v4 | $v5 | $v6) & 0xFFFFFFFF;
	}

	public function distanceTo(Node $a2){
		$v2 = $a2->yCoord - $this->yCoord;
		$v3 = $a2->zCoord - $this->zCoord;
		return sqrt(($v2 * $v2) + (($a2->xCoord - $this->xCoord) * ($a2->xCoord - $this->xCoord)) + ($v3 * $v3));
	}

	public function equals(Node $a2){
		if($this->nodeHash == $a2->nodeHash && $this->xCoord == $a2->xCoord && $this->yCoord == $a2->yCoord){
			return $this->zCoord == $a2->zCoord;
		}else{
			return false;
		}
	}

	public function hashCode(){
		return $this->nodeHash;
	}

	public function inOpenSet(){
		return $this->nodePositionInHeapMaybe >= 0;
	}
}
