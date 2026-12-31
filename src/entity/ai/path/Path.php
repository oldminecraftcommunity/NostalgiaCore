<?php

class Path
{
	/** @var Node[] */
	public $nodes;
	public $pathSize, $currentIndex, $size;

	public function __construct(array $a2){
		$this->pathSize = count($a2);
		$this->size = $this->pathSize;
		$this->currentIndex = 0;
		$this->nodes = [];
		for($i = 0; $i < $this->size; ++$i){
			$n = $a2[$i];
			$this->nodes[$i] = new Node($n->xCoord, $n->yCoord, $n->zCoord);
			$this->nodes[$i]->field_14 = $n->field_14;
			$this->nodes[$i]->field_18 = $n->field_18;
			$this->nodes[$i]->nodeCost = $n->nodeCost;
		}
	}

	/**
	 * vanilla Path::getPos(const Entity*, int)
	 */
	public function getPos($a2, $a3){
		$v4 = $this->nodes[$a3];
		$v5 = (int)($a2->width + 1.0); // vcvts_n_f32_s32 truncation
		return new Vector3($v4->xCoord + $v5, $v4->yCoord, $v4->zCoord + $v5);
	}

	public function currentPos($a2 = null){
		if($a2 !== null){
			return $this->getPos($a2, $this->currentIndex);
		}
		$n = $this->nodes[$this->currentIndex];
		return new Vector3($n->xCoord, $n->yCoord, $n->zCoord);
	}

	public function next(){
		++$this->currentIndex;
	}

	public function isDone(){
		return $this->currentIndex >= $this->size;
	}

	/** @return Node|null */
	public function last(){
		if($this->size <= 0) return null;
		return $this->nodes[$this->size - 1];
	}

	/** @return Node */
	public function get($a2){
		return $this->nodes[$a2];
	}

	public function getSize(){
		return $this->size;
	}

	public function setSize($a2){
		$this->size = $a2;
	}

	public function getIndex(){
		return $this->currentIndex;
	}

	public function setIndex($a2){
		$this->currentIndex = $a2;
	}

	public function sameAs($a2){
		if($a2 === null) return false;
		if($a2->pathSize != $this->pathSize) return false;
		for($i = 0; $i != $a2->pathSize; ++$i){
			$v4 = $this->nodes[$i];
			$v5 = $a2->nodes[$i];
			if($v4->xCoord != $v5->xCoord || $v4->yCoord != $v5->yCoord || $v4->zCoord != $v5->zCoord){
				return false;
			}
		}
		return true;
	}

	public function endsIn(Vector3 $a2){
		$v3 = $this->last();
		if($v3 !== null){
			return $v3->xCoord == (int)$a2->x && $v3->yCoord == (int)$a2->y && $v3->zCoord == (int)$a2->z;
		}
		return false;
	}

	public function endsInXZ(Vector3 $a2){
		$v3 = $this->last();
		if($v3 !== null){
			return $v3->xCoord == (int)$a2->x && $v3->zCoord == (int)$a2->z;
		}
		return false;
	}
}
