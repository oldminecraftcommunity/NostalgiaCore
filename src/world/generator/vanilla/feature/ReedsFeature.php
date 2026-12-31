<?php

class ReedsFeature extends Feature
{
	public function place(Level $level, MTRandom $random, $x, $y, $z){
		$v16 = 20;
		$v8 = $y - 1;
		do{
			$v9 = $x + ($random->genRandInt() & 3);
			$v10 = $v9 - ($random->genRandInt() & 3);
			$v11 = $z + ($random->genRandInt() & 3);
			$v12 = $v11 - ($random->genRandInt() & 3);
			if($level->level->getBlockID($v10, $y, $v12) == 0 && (
				$level->getMaterial($v10 - 1, $v8, $v12) === Material::$water ||
				$level->getMaterial($v10 + 1, $v8, $v12) === Material::$water ||
				$level->getMaterial($v10, $v8, $v12 - 1) === Material::$water ||
				$level->getMaterial($v10, $v8, $v12 + 1) === Material::$water
			)){
				$v14 = $random->genRandInt();
				$v13 = 0;
				$v17 = $random->genRandInt() % ($v14 % 3 + 1) + 2;
				do{
					if(SugarcaneBlock::canSurvive($level, $v10, $v13 + $y, $v12)){
						$level->level->setBlockID($v10, $v13 + $y, $v12, REEDS);
					}
					++$v13;
				}while($v13 < $v17);
			}
			--$v16;
		}while($v16);
		return true;
	}
}
