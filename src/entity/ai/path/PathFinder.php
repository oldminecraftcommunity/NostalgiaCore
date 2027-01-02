<?php

/**
 * Vanilla 0.8.1 PathFinder (A*), ported from PathFinder.cpp
 * levelSource is the server Level instance (vanilla LevelSource).
 *
 * flags (vanilla constructor order a3..a6):
 *  field_34 = canPassDoors
 *  field_35 = canOpenDoors
 *  field_36 = avoidWater
 *  field_37 = canFloat (swim)
 */
class PathFinder
{
	/** @var Node[] */
	public $neighborNodes;
	public $field_34, $field_35, $field_36, $field_37;
	/**
	 * @var Level
	 */
	public $levelSource;
	/** @var BinaryHeap */
	public $heap;
	/** @var Node[] hash => Node */
	public $nodes = [];

	public function __construct($levelSource, $a3, $a4, $a5, $a6){
		$this->neighborNodes = [];
		$this->field_34 = $a3;
		$this->field_36 = $a5;
		$this->field_35 = $a4;
		$this->levelSource = $levelSource;
		$this->field_37 = $a6;
		$this->heap = new BinaryHeap();
	}

	/**
	 * vanilla PathFinder::findPath(Entity*, Entity*, float)
	 */
	public function findPathEntity($a2, $a3, $a4){
		return $this->findPathPos($a2, $a3->x, $a3->boundingBox->minY, $a3->z, $a4);
	}

	/**
	 * vanilla PathFinder::findPath(Entity*, Node*, Node*, Node*, float)
	 */
	public function findPath($a2, Node $a3, Node $a4, Node $a5, $a6){
		$a3->field_14 = 0.0;
		$v9 = $a3;
		$v10 = $a3->distanceTo($a4);
		$a3->field_18 = $v10;
		$a3->nodeCost = $v10;
		$this->heap->clear();
		$this->heap->insert($a3);
		while(!$this->heap->isEmpty()){
			$v11 = $this->heap->pop();
			$v12 = $v11->equals($a4) ? 1 : 0;
			if($v12){
				return $this->reconstruct_path($a3, $a4);
			}
			$v16 = $v11->distanceTo($a4);
			$v17 = $v9->distanceTo($a4);
			$v11->field_24 = 1;
			if($v16 < $v17){
				$v9 = $v11;
			}
			$neighbors = $this->getNeighbors($a2, $v11, $a5, $a4, $a6);
			while($v12 < $neighbors){
				$v18 = $v11->field_14;
				$node = $this->neighborNodes[$v12];
				$v20 = $v18 + $v11->distanceTo($node);
				if(!$node->inOpenSet() || $v20 < $node->field_14){
					$node->field_20 = $v11;
					$node->field_14 = $v20;
					$node->field_18 = $node->distanceTo($a4);
					$v22 = $node->inOpenSet();
					$v23 = $node->field_14;
					$v24 = $node->field_18;
					if($v22){
						$this->heap->changeCost($node, $v23 + $v24);
					}else{
						$node->nodeCost = $v23 + $v24;
						$this->heap->insert($node);
					}
				}
				++$v12;
			}
		}
		if($v9 !== $a3){
			return $this->reconstruct_path($a3, $v9);
		}
		return null;
	}

	/**
	 * vanilla PathFinder::findPath(Entity*, float, float, float, float)
	 */
	public function findPathPos($a2, $a3, $a4, $a5, $a6){
		$this->heap->clear();
		$this->nodes = [];
		$v33 = $this->field_36;
		if($this->field_37 && $a2->inWater){
			$minY = (int)$a2->boundingBox->minY;
			$v25 = (int)floor($a2->x);
			$v26 = (int)floor($a2->z);
			$i = $this->levelSource->getTile($v25, $minY, $v26);
			while($i == WATER || $i == STILL_WATER){
				++$minY;
				$v28 = (int)floor($a2->x);
				$v30 = $v28;
				$v31 = (int)floor($a2->z);
				$i = $this->levelSource->getTile($v30, $minY, $v31);
			}
			$this->field_36 = 0;
		}else{
			$minY = (int)floor($a2->boundingBox->minY + 0.5);
		}
		$v10 = floor($a2->boundingBox->minX);
		$v11 = floor($a2->boundingBox->minZ);
		$node = $this->getNode((int)$v10, $minY, (int)$v11);
		$v34 = $node;
		$v13 = $a2->width * 0.5;
		$v14 = (int)floor($a3 - $v13);
		$v15 = (int)floor($a4);
		$v16 = (int)floor($a5 - $v13);
		$v17 = null;
		if($this->levelSource->getTile($v14, $v15 - 1, $v16)){
			goto LABEL_18;
		}
		$v18 = $a2->width * 0.5;
		$v19 = $v14;
		$v35 = (int)floor($a3 + $v18);
		$v36 = (int)floor($a5 + $v18);
		while($v19 <= $v35){
			for($j = $v16; $j <= $v36; ++$j){
				if($this->levelSource->getTile($v19, $v15 - 1, $j)){
					$v17 = $this->getNode($v19, $v15, $j);
					break 2;
				}
			}
			++$v19;
		}
		if($v17 === null){
			while(!$this->levelSource->getTile($v14, $v15 - 1, $v16) && $v15 > 0){
				--$v15;
			}
LABEL_18:
			$v17 = $this->getNode($v14, $v15, $v16);
		}
		$v32 = (int)floor($a2->width + 1.0);
		$v37 = new Node((int)$v32, (int)floor($a2->height + 1.0), (int)$v32);
		$result = $this->findPath($a2, $v34, $v17, $v37, $a6);
		$this->field_36 = $v33;
		return $result;
	}

	/**
	 * vanilla PathFinder::findPath(Entity*, int, int, int, float)
	 */
	public function findPathXYZ($a2, $a3, $a4, $a5, $a6){
		return $this->findPathPos($a2, (float)$a3 + 0.5, (float)$a4 + 0.5, (float)$a5 + 0.5, $a6);
	}

	/**
	 * vanilla PathFinder::getNeighbors(Entity*, Node*, Node*, Node*, float)
	 * @return int
	 */
	public function getNeighbors($a2, Node $a3, Node $a4, Node $a5, $a6){
		$v10 = $this->isFree($a2, $a3->xCoord, $a3->yCoord + 1, $a3->zCoord, $a4) == 1 ? 1 : 0;
		$node = $this->getNodeEntity($a2, $a3->xCoord, $a3->yCoord, $a3->zCoord + 1, $a4, $v10);
		$v12 = $this->getNodeEntity($a2, $a3->xCoord - 1, $a3->yCoord, $a3->zCoord, $a4, $v10);
		$v13 = $this->getNodeEntity($a2, $a3->xCoord + 1, $a3->yCoord, $a3->zCoord, $a4, $v10);
		$v14 = $this->getNodeEntity($a2, $a3->xCoord, $a3->yCoord, $a3->zCoord - 1, $a4, $v10);
		if($node !== null && !$node->field_24 && $node->distanceTo($a5) < $a6){
			$v15 = 1;
			$this->neighborNodes[0] = $node;
		}else{
			$v15 = 0;
		}
		if($v12 !== null){
			if(!$v12->field_24 && $v12->distanceTo($a5) < $a6){
				$this->neighborNodes[$v15++] = $v12;
			}
		}
		if($v13 !== null){
			if(!$v13->field_24 && $v13->distanceTo($a5) < $a6){
				$this->neighborNodes[$v15++] = $v13;
			}
		}
		if($v14 !== null){
			if(!$v14->field_24 && $v14->distanceTo($a5) < $a6){
				$this->neighborNodes[$v15++] = $v14;
			}
		}
		return $v15;
	}

	/**
	 * vanilla PathFinder::getNode(Entity*, int, int, int, Node*, int)
	 * @return Node|null
	 */
	public function getNodeEntity($a2, $a3, $a4, $a5, Node $a6, $a7){
		$v10 = $a4;
		$isFree = $this->isFree($a2, $a3, $a4, $a5, $a6);
		if($isFree == 2){
			return $this->getNode($a3, $v10, $a5);
		}
		if($isFree != 1){
			if($a7 <= 0 || $isFree == -3 || $isFree == -4){
				return null;
			}
LABEL_9:
			$v10 += $a7;
			if($this->isFree($a2, $a3, $v10, $a5, $a6) != 1){
				return null;
			}
			$node = $this->getNode($a3, $v10, $a5);
			if($node === null){
				return null;
			}
			return $this->checkUp($a2, $node, $a3, $v10, $a5, $a6);
		}
		$node = $this->getNode($a3, $v10, $a5);
		if($node !== null){
			return $this->checkUp($a2, $node, $a3, $v10, $a5, $a6);
		}
		if($a7 > 0){
			goto LABEL_9;
		}
		return null;
	}

	/**
	 * vanilla up-check loop after LABEL_17
	 */
	private function checkUp($a2, $node, $a3, $v10, $a5, $a6){
		$v15 = 4;
		while($v10 > 0){
			$v14 = $this->isFree($a2, $a3, $v10 - 1, $a5, $a6);
			if($this->field_36 && $v14 == -1){
				return null;
			}
			if($v14 != 1){
				if($v14 != -2){
					return $node;
				}
				return null;
			}
			if(--$v15 == 0){
				return null;
			}
			if(--$v10 == 0){
				return $node;
			}
			$node = $this->getNode($a3, $v10, $a5);
		}
		return $node;
	}

	/**
	 * vanilla PathFinder::getNode(int, int, int)
	 * @return Node
	 */
	public function getNode($x, $y, $z){
		$hash = Node::createHash($x, $y, $z);
		if(isset($this->nodes[$hash])){
			return $this->nodes[$hash];
		}
		$r = new Node($x, $y, $z);
		$this->nodes[$hash] = $r;
		return $r;
	}

	private function isPathfindableTile($blockID, $x, $y, $z){
		if($blockID == WOOD_DOOR_BLOCK || $blockID == IRON_DOOR_BLOCK){
			return DoorBlock::isOpen($this->levelSource, $x, $y, $z);
		}
		if($blockID == FENCE_GATE || $blockID == TRAPDOOR){
			return ($this->levelSource->level->getBlockDamage($x, $y, $z) & 4) != 0;
		}
		$mat = StaticBlock::getMaterial($blockID);
		if($mat === null) return true;
		return !$mat->blocksMotion;
	}

	/**
	 * vanilla PathFinder::isFree(Entity*, int, int, int, Node*)
	 * @return int
	 */
	public function isFree($a2, $x, $y, $z, Node $a6){
		$v8 = 0;
		for($v7 = $x; $v7 < $x + $a6->xCoord; ++$v7){
			for($v13 = $y; $v13 < $y + $a6->yCoord; ++$v13){
				for($v12 = $z; $v12 < $z + $a6->zCoord; ++$v12){
					$v10 = $this->levelSource->getTile($v7, $v13, $v12);
					if($v10 > 0){
						if($v10 == TRAPDOOR){
							$v8 = 1; // vanilla LABEL_11
						}else if($v10 == WATER || $v10 == STILL_WATER){
							if($this->field_36){
								return -1;
							}
							$v8 = 1;
						}else if($v10 == LAVA || $v10 == STILL_LAVA){
							if(!$a2->inLava){
								return -2;
							}
						}else if(!$this->field_34 && $v10 == WOOD_DOOR_BLOCK){
							return 0;
						}
						// v14 = Tile::tiles[v9]
						if(!$this->isPathfindableTile($v10, $v7, $v13, $v12) && (!$this->field_35 || $v10 != WOOD_DOOR_BLOCK)){
							if($v10 == FENCE || $v10 == FENCE_GATE){
								return -3;
							}
							if($v10 == TRAPDOOR){
								return -4;
							}
							return 0;
						}
					}
				}
			}
		}
		if($v8){
			return 2;
		}else{
			return 1;
		}
	}

	/**
	 * vanilla PathFinder::reconstruct_path(Node*, Node*)
	 * @return Path
	 */
	public function reconstruct_path($a2, $a3){
		$v4 = $a3;
		for($size = 1;; ++$size){
			$v4 = $v4->field_20;
			if($v4 === null){
				break;
			}
		}
		$v6 = [];
		$a3c = $a3;
		$v4_ = 0;
		do{
			$v6[$size - 1 - $v4_] = $a3c;
			$a3c = $a3c->field_20;
			++$v4_;
		}while($a3c !== null);
		return new Path($v6);
	}
}
