import { describe, expect, it } from 'vitest';
import {
    applyMove,
    projectMove,
    TREE_INDENT,
    withoutDescendants,
} from './category-tree-moves';

// 1 News > 2 Sport > 3 Football, then 4 Culture
const tree = [
    { id: 1, parent_id: null, depth: 0 },
    { id: 2, parent_id: 1, depth: 1 },
    { id: 3, parent_id: 2, depth: 2 },
    { id: 4, parent_id: null, depth: 0 },
];

const shape = (nodes: typeof tree) =>
    nodes.map((node) => [node.id, node.parent_id, node.depth]);

describe('category tree moves', () => {
    it('hides the descendants of the dragged node', () => {
        expect(withoutDescendants(tree, 2).map((node) => node.id)).toEqual([
            1, 2, 4,
        ]);
    });

    it('moves a node with its descendants', () => {
        const moved = applyMove(tree, { activeId: 2, overId: 4, offset: 0 });

        expect(shape(moved as typeof tree)).toEqual([
            [1, null, 0],
            [4, null, 0],
            [2, 4, 1],
            [3, 2, 2],
        ]);
    });

    it('changes the parent on a sideways drag in place', () => {
        const moved = applyMove(tree, {
            activeId: 4,
            overId: 4,
            offset: TREE_INDENT * 2,
        });

        expect(shape(moved as typeof tree)[3]).toEqual([4, 2, 2]);
    });

    it('limits the level by the rows above and below', () => {
        const far = TREE_INDENT * 10;

        expect(
            projectMove(tree, { activeId: 4, overId: 4, offset: far }).depth,
        ).toBe(3);
        expect(
            projectMove(tree, { activeId: 4, overId: 1, offset: far }),
        ).toEqual({ depth: 0, parentId: null });
        // Row 2 sits below, so the node cannot be a root here.
        expect(
            projectMove(tree, { activeId: 4, overId: 2, offset: -far }),
        ).toEqual({ depth: 1, parentId: 1 });
    });
});
