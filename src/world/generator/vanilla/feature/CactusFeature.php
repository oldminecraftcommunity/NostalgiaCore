<?php

class CactusFeature extends Feature
{
	public function place(Level $level, MTRandom $random, $x, $y, $z){
		$v17 = 10;
		do{
			$v8 = $x + ($random->genRandInt() & 7);
			$v9 = $v8 - ($random->genRandInt() & 7);
			$v10 = $y + ($random->genRandInt() & 3);
			$v11 = $v10 - ($random->genRandInt() & 3);
			$v12 = $z + ($random->genRandInt() & 7);
			$v13 = $v12 - ($random->genRandInt() & 7);
			if($level->level->getBlockID($v9, $v11, $v13) == 0){
				$v14 = $random->genRandInt();
				$v15 = 0;
				$v18 = $random->genRandInt() % ($v14 % 3 + 1);
				do{
					if(CactusBlock::canSurvive($level, $v9, $v15 + $v11, $v13)){
						$level->level->setBlockID($v9, $v15 + $v11, $v13, CACTUS);
					}
					++$v15;
				}while($v18 >= $v15);
			}
			--$v17;
		}while($v17);
		return true;
	}
}
