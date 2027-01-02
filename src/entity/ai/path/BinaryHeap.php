<?php

class BinaryHeap
{
	/** @var Node[] */
	public $array = [];
	public $_size = 0;

	public function _init(){
		$this->array = [];
		$this->_size = 0;
	}

	public function __construct(){
		$this->_init();
	}

	public function clear(){
		$this->_size = 0;
		$this->array = [];
	}

	/** @return Node */
	public function peek(){
		return $this->array[0];
	}

	public function size(){
		return $this->_size;
	}

	public function upHeap($a2){
		$v2 = $this->array[$a2];
		$nodeCost = $v2->nodeCost;
		while($a2 > 0){
			$v4 = $this->array[($a2 - 1) >> 1];
			if($nodeCost >= $v4->nodeCost){
				break;
			}
			$this->array[$a2] = $v4;
			$v4->nodePositionInHeapMaybe = $a2;
			$a2 = ($a2 - 1) >> 1;
		}
		$this->array[$a2] = $v2;
		$v2->nodePositionInHeapMaybe = $a2;
	}

	public function insert(Node $a2){
		$this->array[$this->_size] = $a2;
		$a2->nodePositionInHeapMaybe = $this->_size;
		$v9 = $this->_size;
		$this->_size = $v9 + 1;
		$this->upHeap($v9);
	}

	public function downHeap($a2){
		$v2 = $this->array[$a2];
		$nodeCost = $v2->nodeCost;
		while(true){
			$size = $this->_size;
			$v5 = 2 * $a2 + 1;
			$v6 = 2 * $a2 + 2;
			if($v5 >= $size){
				break;
			}
			if($v6 < $size){
				$v9 = $this->array[$v6];
				$v8 = $v9->nodeCost;
			}else{
				$v8 = PHP_FLOAT_MAX;
				$v9 = null;
			}
			$v10 = $this->array[$v5];
			$v11 = $v10->nodeCost;
			if($v11 >= $v8){
				if($v8 >= $nodeCost){
					break;
				}
				$this->array[$a2] = $v9;
				$v9->nodePositionInHeapMaybe = $a2;
				$a2 = 2 * $a2 + 2;
			}else{
				if($v11 >= $nodeCost){
					break;
				}
				$this->array[$a2] = $v10;
				$v10->nodePositionInHeapMaybe = $a2;
				$a2 = 2 * $a2 + 1;
			}
		}
		$this->array[$a2] = $v2;
		$v2->nodePositionInHeapMaybe = $a2;
	}

	public function changeCost(Node $a2, $a3){
		$nodeCost = $a2->nodeCost;
		$a2->nodeCost = $a3;
		$nodePositionInHeapMaybe = $a2->nodePositionInHeapMaybe;
		if($a3 >= $nodeCost){
			$this->downHeap($nodePositionInHeapMaybe);
		}else{
			$this->upHeap($nodePositionInHeapMaybe);
		}
	}

	public function remove(Node $a2){
		$nodePositionInHeapMaybe = $a2->nodePositionInHeapMaybe;
		$v5 = $this->_size - 1;
		$this->_size = $v5;
		$this->array[$nodePositionInHeapMaybe] = $this->array[$v5];
		unset($this->array[$this->_size]);
		$v6 = $a2->nodePositionInHeapMaybe;
		if($this->_size > $v6){
			if($this->array[$v6]->nodeCost >= $a2->nodeCost){
				$this->downHeap($v6);
			}else{
				$this->upHeap($v6);
			}
		}
		$a2->nodePositionInHeapMaybe = -1;
	}

	/** @return Node */
	public function pop(){
		$v2 = $this->_size - 1;
		$v3 = $this->array[0];
		$this->_size = $v2;
		$this->array[0] = $this->array[$v2];
		unset($this->array[$this->_size]);
		if($this->_size > 0){
			$this->downHeap(0);
		}
		$v3->nodePositionInHeapMaybe = -1;
		return $v3;
	}

	public function isEmpty(){
		return $this->_size == 0;
	}
}
