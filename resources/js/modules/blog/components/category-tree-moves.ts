import { arrayMove } from '@dnd-kit/sortable';

/** Width of one tree level in the list, in pixels. A sideways drag of this distance changes one level. */
export const TREE_INDENT = 24;

/** A tree row. The rows are in tree order: each parent, then its children. */
export type TreeNode = { id: number; parent_id: number | null; depth: number };

export type TreeMove = {
    activeId: number;
    overId: number;
    /** How far the row was dragged sideways, in pixels. */
    offset: number;
};

/** The node with its descendants: the rows after it that are deeper than it. */
function branchOf<Node extends TreeNode>(nodes: Node[], id: number): Node[] {
    const start = nodes.findIndex((node) => node.id === id);

    if (start === -1) {
        return [];
    }

    const length = nodes
        .slice(start + 1)
        .findIndex((node) => node.depth <= nodes[start].depth);

    return length === -1
        ? nodes.slice(start)
        : nodes.slice(start, start + 1 + length);
}

/** The rows without the descendants of the dragged node, which move with it. */
export function withoutDescendants<Node extends TreeNode>(
    nodes: Node[],
    id: number,
): Node[] {
    const descendants = new Set(
        branchOf(nodes, id)
            .slice(1)
            .map((node) => node.id),
    );

    return nodes.filter((node) => !descendants.has(node.id));
}

/**
 * Where the dragged node lands. It can be at most one level below the row above it, and not above the level of the
 * row below it, because that row would then change its parent.
 */
export function projectMove<Node extends TreeNode>(
    nodes: Node[],
    { activeId, overId, offset }: TreeMove,
): { depth: number; parentId: number | null } {
    const visible = withoutDescendants(nodes, activeId);
    const from = visible.findIndex((node) => node.id === activeId);
    const to = visible.findIndex((node) => node.id === overId);
    const moved = arrayMove(visible, from, to);
    const above = moved[to - 1];
    const below = moved[to + 1];
    const wanted = visible[from].depth + Math.round(offset / TREE_INDENT);
    const depth = Math.max(
        below?.depth ?? 0,
        Math.min(wanted, above ? above.depth + 1 : 0),
    );
    const parent = moved
        .slice(0, to)
        .reverse()
        .find((node) => node.depth === depth - 1);

    return { depth, parentId: parent?.id ?? null };
}

/** The rows after the move. The descendants of the node keep their place under it. */
export function applyMove<Node extends TreeNode>(
    nodes: Node[],
    move: TreeMove,
): Node[] {
    const { depth, parentId } = projectMove(nodes, move);
    const visible = withoutDescendants(nodes, move.activeId);
    const [active, ...descendants] = branchOf(nodes, move.activeId);
    const shift = depth - active.depth;

    return arrayMove(
        visible,
        visible.findIndex((node) => node.id === move.activeId),
        visible.findIndex((node) => node.id === move.overId),
    ).flatMap((node) =>
        node.id === move.activeId
            ? [
                  { ...active, depth, parent_id: parentId },
                  ...descendants.map((descendant) => ({
                      ...descendant,
                      depth: descendant.depth + shift,
                  })),
              ]
            : [node],
    );
}
