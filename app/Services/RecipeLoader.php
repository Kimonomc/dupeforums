<?php
namespace App\Services;

class RecipeLoader {
    private $recipeDir;
    private $textureFsBase;
    private $textureUrlBase;
    private $tagMap;
    private $itemPool = null;

    public function __construct($recipeDir, $textureFsDir, $textureUrlBase = '/captcha/textures') {
        $this->recipeDir = $recipeDir;
        $this->textureFsBase = $textureFsDir;
        $this->textureUrlBase = $textureUrlBase;
        $this->initTagMap();
    }

    private function isInvalidTextureName($name) {
        $badPatterns = [
            '/_north$/', '/_south$/', '/_east$/', '/_west$/',
            '/_top$/', '/_bottom$/', '/_side$/', '/_up$/', '/_down$/',
            '/_inner$/', '/_outer$/', '/_front$/', '/_back$/', '/_end$/',
            '/_on$/', '/_off$/', '/_lit$/', '/_locked$/', '/_unpowered$/', '/_powered$/',
            '/_stage_/', '/_overlay$/', '/_corner$/', '/_pulse$/',
            '/_0$/', '/_1$/', '/_2$/', '/_3$/', '/_4$/', '/_5$/', '/_6$/', '/_7$/', '/_8$/', '/_9$/',
            '/_00$/', '/_01$/', '/_02$/', '/_03$/', '/_04$/', '/_05$/', '/_06$/', '/_07$/', '/_08$/', '/_09$/',
            '/_10$/', '/_11$/', '/_12$/', '/_13$/', '/_14$/', '/_15$/', '/_16$/', '/_17$/', '/_18$/', '/_19$/',
            '/_20$/', '/_21$/', '/_22$/', '/_23$/', '/_24$/', '/_25$/', '/_26$/', '/_27$/', '/_28$/', '/_29$/',
            '/_30$/', '/_31$/', '/_32$/', '/_33$/', '/_34$/', '/_35$/', '/_36$/', '/_37$/', '/_38$/', '/_39$/',
            '/_40$/', '/_41$/', '/_42$/', '/_43$/', '/_44$/', '/_45$/', '/_46$/', '/_47$/', '/_48$/', '/_49$/',
            '/_50$/', '/_51$/', '/_52$/', '/_53$/', '/_54$/', '/_55$/', '/_56$/', '/_57$/', '/_58$/', '/_59$/',
            '/_60$/', '/_61$/', '/_62$/', '/_63$/',
            '/^destroy_stage/', '/^debug/', '/^water_/', '/^lava_/',
            '/_flow/', '/_still/', '/door_top/', '/door_bottom/',
            '/_bm$/', '/_zm$/', '/_bl$/', '/_br$/', '/_tl$/', '/_tr$/',
            '/_d$/', '/_u$/', '/_ns$/', '/_ew$/',
            '/^comparator/', '/^repeater/', '/^piston_/', '/_piston/',
            '/_connected$/', '/_ne$/', '/_nw$/', '/_se$/', '/_sw$/',
            '/_above_/', '/_below_/', '/_side_alt/', '/_line$/',
        ];
        foreach ($badPatterns as $pat) {
            if (preg_match($pat, $name)) return true;
        }
        return false;
    }

    private function buildItemPool() {
        if ($this->itemPool !== null) return $this->itemPool;

        $this->itemPool = [];

        $recipes = $this->getValidRecipesWithTextures();
        foreach ($recipes as $recipe) {
            $resultId = $recipe['result'];
            $resultTex = $this->getItemTextureUrl($resultId);
            if ($resultTex) {
                $this->itemPool[$resultId] = $resultTex;
            }
            for ($r = 0; $r < 3; $r++) {
                for ($c = 0; $c < 3; $c++) {
                    $cell = $recipe['concrete_grid'][$r][$c];
                    if ($cell) {
                        $tex = $this->getItemTextureUrl($cell);
                        if ($tex) {
                            $this->itemPool[$cell] = $tex;
                        }
                    }
                }
            }
        }

        $itemDir = $this->textureFsBase . '/item';
        if (is_dir($itemDir)) {
            $itemFiles = glob($itemDir . '/*.png');
            foreach ($itemFiles as $f) {
                $name = basename($f, '.png');
                if ($this->isInvalidTextureName($name)) continue;
                $id = 'minecraft:' . $name;
                if (!isset($this->itemPool[$id])) {
                    $this->itemPool[$id] = $this->textureUrlBase . '/item/' . $name . '.png';
                }
            }
        }

        return $this->itemPool;
    }

    private function initTagMap() {
        $this->tagMap = [
            'minecraft:planks' => [
                'minecraft:oak_planks', 'minecraft:birch_planks', 'minecraft:spruce_planks',
                'minecraft:jungle_planks', 'minecraft:acacia_planks', 'minecraft:dark_oak_planks',
                'minecraft:cherry_planks', 'minecraft:mangrove_planks', 'minecraft:bamboo_planks',
                'minecraft:crimson_planks', 'minecraft:warped_planks', 'minecraft:pale_oak_planks'
            ],
            'minecraft:logs' => [
                'minecraft:oak_log', 'minecraft:birch_log', 'minecraft:spruce_log',
                'minecraft:jungle_log', 'minecraft:acacia_log', 'minecraft:dark_oak_log',
                'minecraft:cherry_log', 'minecraft:mangrove_log', 'minecraft:crimson_stem',
                'minecraft:warped_stem', 'minecraft:pale_oak_log'
            ],
            'minecraft:oak_logs' => ['minecraft:oak_log', 'minecraft:oak_wood'],
            'minecraft:birch_logs' => ['minecraft:birch_log', 'minecraft:birch_wood'],
            'minecraft:spruce_logs' => ['minecraft:spruce_log', 'minecraft:spruce_wood'],
            'minecraft:jungle_logs' => ['minecraft:jungle_log', 'minecraft:jungle_wood'],
            'minecraft:acacia_logs' => ['minecraft:acacia_log', 'minecraft:acacia_wood'],
            'minecraft:dark_oak_logs' => ['minecraft:dark_oak_log', 'minecraft:dark_oak_wood'],
            'minecraft:cherry_logs' => ['minecraft:cherry_log', 'minecraft:cherry_wood'],
            'minecraft:mangrove_logs' => ['minecraft:mangrove_log', 'minecraft:mangrove_wood'],
            'minecraft:crimson_stems' => ['minecraft:crimson_stem', 'minecraft:crimson_hyphae'],
            'minecraft:warped_stems' => ['minecraft:warped_stem', 'minecraft:warped_hyphae'],
            'minecraft:pale_oak_logs' => ['minecraft:pale_oak_log', 'minecraft:pale_oak_wood'],
            'minecraft:bamboo_blocks' => ['minecraft:bamboo_block'],
            'minecraft:wooden_slabs' => [
                'minecraft:oak_slab', 'minecraft:birch_slab', 'minecraft:spruce_slab',
                'minecraft:jungle_slab', 'minecraft:acacia_slab', 'minecraft:dark_oak_slab',
                'minecraft:cherry_slab', 'minecraft:mangrove_slab', 'minecraft:bamboo_slab',
                'minecraft:crimson_slab', 'minecraft:warped_slab', 'minecraft:pale_oak_slab'
            ],
            'minecraft:coals' => ['minecraft:coal', 'minecraft:charcoal'],
            'minecraft:wooden_tool_materials' => [
                'minecraft:oak_planks', 'minecraft:birch_planks', 'minecraft:spruce_planks',
                'minecraft:jungle_planks', 'minecraft:acacia_planks', 'minecraft:dark_oak_planks',
                'minecraft:cherry_planks', 'minecraft:mangrove_planks', 'minecraft:bamboo_planks',
                'minecraft:pale_oak_planks'
            ],
            'minecraft:stone_crafting_materials' => ['minecraft:cobblestone'],
            'minecraft:diamond_tool_materials' => ['minecraft:diamond'],
            'minecraft:iron_tool_materials' => ['minecraft:iron_ingot'],
            'minecraft:gold_tool_materials' => ['minecraft:gold_ingot'],
            'minecraft:copper_tool_materials' => ['minecraft:copper_ingot'],
            'minecraft:netherite_tool_materials' => ['minecraft:netherite_ingot'],
            'minecraft:wool' => [
                'minecraft:white_wool', 'minecraft:orange_wool', 'minecraft:magenta_wool',
                'minecraft:light_blue_wool', 'minecraft:yellow_wool', 'minecraft:lime_wool',
                'minecraft:pink_wool', 'minecraft:gray_wool', 'minecraft:light_gray_wool',
                'minecraft:cyan_wool', 'minecraft:purple_wool', 'minecraft:blue_wool',
                'minecraft:brown_wool', 'minecraft:green_wool', 'minecraft:red_wool',
                'minecraft:black_wool'
            ],
            'minecraft:eggs' => ['minecraft:egg'],
            'minecraft:leaves' => [
                'minecraft:oak_leaves', 'minecraft:birch_leaves', 'minecraft:spruce_leaves',
                'minecraft:jungle_leaves', 'minecraft:acacia_leaves', 'minecraft:dark_oak_leaves',
                'minecraft:cherry_leaves', 'minecraft:mangrove_leaves', 'minecraft:pale_oak_leaves'
            ],
            'minecraft:smelts_to_glass' => ['minecraft:sand'],
            'minecraft:logs_that_burn' => [
                'minecraft:oak_log', 'minecraft:birch_log', 'minecraft:spruce_log',
                'minecraft:jungle_log', 'minecraft:acacia_log', 'minecraft:dark_oak_log',
                'minecraft:cherry_log', 'minecraft:mangrove_log', 'minecraft:pale_oak_log'
            ],
            'minecraft:dirt' => ['minecraft:dirt'],
            'minecraft:sand' => ['minecraft:sand'],
            'minecraft:flowers' => ['minecraft:dandelion', 'minecraft:poppy', 'minecraft:blue_orchid', 'minecraft:allium'],
        ];
    }

    public function resolveItem($itemRef) {
        if (is_string($itemRef)) {
            if (strpos($itemRef, '#') === 0) {
                $tagName = substr($itemRef, 1);
                if (isset($this->tagMap[$tagName])) {
                    return $this->tagMap[$tagName];
                }
                return null;
            }
            return [$itemRef];
        }
        if (is_array($itemRef)) {
            $resolved = [];
            foreach ($itemRef as $item) {
                $sub = $this->resolveItem($item);
                if ($sub) {
                    $resolved = array_merge($resolved, $sub);
                }
            }
            return array_unique($resolved);
        }
        return null;
    }

    /**
     * 读取全部可用配方：有序合成（crafting_shaped）与无序合成（crafting_shapeless）。
     * 统一结构：grid 为 3x3 的「候选物品数组 / null」，供后续挑选具体物品。
     */
    public function getAllRecipes() {
        $recipes = [];
        $files = glob($this->recipeDir . '/*.json');

        foreach ($files as $file) {
            $data = json_decode((string)file_get_contents($file), true);
            if (!$data) continue;

            $type = $data['type'] ?? '';
            $result = $data['result'] ?? null;
            if (!isset($result['id'])) continue;
            $resultId = $result['id'];
            $resultCount = (int)($result['count'] ?? 1);

            $recipe = null;
            if ($type === 'minecraft:crafting_shaped') {
                if (!isset($data['pattern'], $data['key'])) continue;
                $recipe = $this->parseShaped((array)$data['pattern'], (array)$data['key'], $resultId, $resultCount);
            } elseif ($type === 'minecraft:crafting_shapeless') {
                if (!isset($data['ingredients']) || !is_array($data['ingredients'])) continue;
                $recipe = $this->parseShapeless($data['ingredients'], $resultId, $resultCount);
            } else {
                continue;
            }

            if ($recipe) {
                $recipe['file'] = basename($file, '.json');
                $recipes[] = $recipe;
            }
        }

        return $recipes;
    }

    /** 有序合成：pattern + key → 3x3 候选格 */
    private function parseShaped(array $pattern, array $key, string $resultId, int $resultCount): ?array {
        $height = count($pattern);
        if ($height < 1 || $height > 3) return null;
        $width = 0;
        foreach ($pattern as $row) { $width = max($width, strlen((string)$row)); }
        if ($width < 1 || $width > 3) return null;

        $grid = array_fill(0, 3, array_fill(0, 3, null));
        $used = [];
        for ($r = 0; $r < $height; $r++) {
            $row = (string)$pattern[$r];
            for ($c = 0; $c < strlen($row); $c++) {
                $char = $row[$c];
                if ($char === ' ') continue;
                if (!isset($key[$char])) return null;
                $resolved = $this->resolveItem($key[$char]);
                if (!$resolved) return null;
                $grid[$r][$c] = $resolved;
                foreach ($resolved as $it) { $used[$it] = true; }
            }
        }

        return [
            'grid' => $grid, 'shaped' => true, 'width' => $width, 'height' => $height,
            'result' => $resultId, 'result_count' => $resultCount, 'used_items' => array_keys($used),
        ];
    }

    /** 无序合成：ingredients → 依次铺进 3x3（位置无意义，仅用于展示与出题） */
    private function parseShapeless(array $ingredients, string $resultId, int $resultCount): ?array {
        $count = count($ingredients);
        if ($count < 1 || $count > 9) return null;

        $grid = array_fill(0, 3, array_fill(0, 3, null));
        $used = [];
        $k = 0;
        foreach ($ingredients as $ing) {
            $resolved = $this->resolveItem($ing);
            if (!$resolved) return null;
            $grid[intdiv($k, 3)][$k % 3] = $resolved;
            foreach ($resolved as $it) { $used[$it] = true; }
            $k++;
        }

        return [
            'grid' => $grid, 'shaped' => false,
            'width' => min(3, $count), 'height' => (int)ceil($count / 3),
            'result' => $resultId, 'result_count' => $resultCount, 'used_items' => array_keys($used),
        ];
    }

    /** 把 3x3 裁到最小外接矩形（去掉四周全空的行列），用于「有序合成」忽略摆放偏移 */
    public function normalizeGrid(array $grid): array {
        $cells = [];
        $minR = $maxR = $minC = $maxC = null;
        for ($r = 0; $r < 3; $r++) {
            for ($c = 0; $c < 3; $c++) {
                $v = $grid[$r][$c] ?? null;
                $cells[$r][$c] = $v;
                if ($v === null) continue;
                if ($minR === null) { $minR = $maxR = $r; $minC = $maxC = $c; continue; }
                if ($r < $minR) $minR = $r;
                if ($r > $maxR) $maxR = $r;
                if ($c < $minC) $minC = $c;
                if ($c > $maxC) $maxC = $c;
            }
        }
        if ($minR === null) return [];

        $out = [];
        for ($r = $minR; $r <= $maxR; $r++) {
            $line = [];
            for ($c = $minC; $c <= $maxC; $c++) { $line[] = $cells[$r][$c]; }
            $out[] = $line;
        }
        return $out;
    }

    public function getItemTexturePath($itemId) {
        $name = str_replace('minecraft:', '', $itemId);
        $path = $this->textureFsBase . '/item/' . $name . '.png';
        if (file_exists($path)) {
            return $path;
        }
        return null;
    }

    public function getItemTextureUrl($itemId) {
        if ($this->getItemTexturePath($itemId)) {
            $name = str_replace('minecraft:', '', $itemId);
            return $this->textureUrlBase . '/item/' . $name . '.png';
        }
        return null;
    }

    public function getValidRecipesWithTextures() {
        $recipes = $this->getAllRecipes();
        $validRecipes = [];

        foreach ($recipes as $recipe) {
            $allHaveTexture = true;
            $resultTexture = $this->getItemTextureUrl($recipe['result']);
            if (!$resultTexture) continue;

            $concreteGrid = [];
            for ($r = 0; $r < 3; $r++) {
                $concreteGrid[$r] = [];
                for ($c = 0; $c < 3; $c++) {
                    $cell = $recipe['grid'][$r][$c];
                    if ($cell === null) {
                        $concreteGrid[$r][$c] = null;
                    } else {
                        $chosen = null;
                        $available = [];
                        foreach ($cell as $itemOpt) {
                            if ($this->getItemTexturePath($itemOpt)) {
                                $available[] = $itemOpt;
                            }
                        }
                        if (empty($available)) {
                            $allHaveTexture = false;
                            break 2;
                        }
                        $chosen = $available[array_rand($available)];
                        $concreteGrid[$r][$c] = $chosen;
                    }
                }
            }

            if (!$allHaveTexture) continue;

            $recipe['concrete_grid'] = $concreteGrid;
            $recipe['result_texture'] = $resultTexture;
            $validRecipes[] = $recipe;
        }

        return $validRecipes;
    }

    public function generateCaptchaPuzzle($missingCount = null) {
        $recipes = $this->getValidRecipesWithTextures();
        if (empty($recipes)) return null;

        $recipe = $recipes[array_rand($recipes)];

        if ($missingCount === null) {
            $filledCells = 0;
            for ($r = 0; $r < 3; $r++) {
                for ($c = 0; $c < 3; $c++) {
                    if ($recipe['concrete_grid'][$r][$c] !== null) {
                        $filledCells++;
                    }
                }
            }
            $maxMissing = min(3, $filledCells - 1);
            $missingCount = rand(1, max(1, $maxMissing));
        }

        $filledPositions = [];
        for ($r = 0; $r < 3; $r++) {
            for ($c = 0; $c < 3; $c++) {
                if ($recipe['concrete_grid'][$r][$c] !== null) {
                    $filledPositions[] = ['row' => $r, 'col' => $c];
                }
            }
        }

        $missingPositions = [];
        $missingKeys = array_rand($filledPositions, min($missingCount, count($filledPositions)));
        if (!is_array($missingKeys)) {
            $missingKeys = [$missingKeys];
        }
        foreach ($missingKeys as $key) {
            $missingPositions[] = $filledPositions[$key];
        }

        $displayGrid = $recipe['concrete_grid'];
        $requiredItems = [];
        foreach ($missingPositions as $pos) {
            $item = $displayGrid[$pos['row']][$pos['col']];
            $requiredItems[] = [
                'row' => $pos['row'],
                'col' => $pos['col'],
                'item' => $item
            ];
            $displayGrid[$pos['row']][$pos['col']] = null;
        }

        $inventory = [];
        $requiredItemIds = [];
        foreach ($requiredItems as $req) {
            $requiredItemIds[$req['item']] = true;
        }

        foreach ($requiredItems as $req) {
            $tex = $this->getItemTextureUrl($req['item']);
            if (!$tex) continue;
            $inventory[] = [
                'item' => $req['item'],
                'texture' => $tex
            ];
        }

        $allItems = $this->buildItemPool();

        $distractorsNeeded = max(0, 9 - count($inventory));
        $distractorKeys = array_keys($allItems);
        shuffle($distractorKeys);
        $addedDistractors = 0;
        foreach ($distractorKeys as $distId) {
            if ($addedDistractors >= $distractorsNeeded) break;
            if (isset($requiredItemIds[$distId])) continue;
            if ($distId === $recipe['result']) continue;
            $inventory[] = [
                'item' => $distId,
                'texture' => $allItems[$distId]
            ];
            $addedDistractors++;
        }

        while (count($inventory) < 9) {
            $randomItem = $distractorKeys[array_rand($distractorKeys)];
            $inventory[] = [
                'item' => $randomItem,
                'texture' => $allItems[$randomItem]
            ];
        }

        shuffle($inventory);

        $gridWithTextures = [];
        for ($r = 0; $r < 3; $r++) {
            $gridWithTextures[$r] = [];
            for ($c = 0; $c < 3; $c++) {
                $it = $displayGrid[$r][$c];
                if ($it) {
                    $gridWithTextures[$r][$c] = [
                        'item' => $it,
                        'texture' => $this->getItemTextureUrl($it)
                    ];
                } else {
                    $gridWithTextures[$r][$c] = null;
                }
            }
        }

        // 判定答案：有序合成比对「归一化后的图案」，无序合成比对「物品多重集」——只看结果是否正确
        $concrete = $recipe['concrete_grid'];
        if ($recipe['shaped']) {
            $answer = [
                'kind' => 'shaped',
                'pattern' => $this->normalizeGrid($concrete),
            ];
        } else {
            $items = [];
            for ($r = 0; $r < 3; $r++) {
                for ($c = 0; $c < 3; $c++) {
                    if ($concrete[$r][$c] !== null) { $items[] = $concrete[$r][$c]; }
                }
            }
            sort($items);
            $answer = ['kind' => 'shapeless', 'items' => $items];
        }

        return [
            'puzzle_id' => md5(uniqid(mt_rand(), true)),
            'shaped' => (bool)$recipe['shaped'],
            'grid' => $gridWithTextures,
            'inventory' => $inventory,
            'result' => [
                'item' => $recipe['result'],
                'texture' => $recipe['result_texture'],
                'count' => $recipe['result_count']
            ],
            'answer' => $answer,
        ];
    }
}
