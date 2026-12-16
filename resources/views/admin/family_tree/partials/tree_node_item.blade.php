@php
    $children = $childrenByParent[$node->id] ?? [];
    $hasChildren = count($children) > 0;
    $isExpandedByDefault = $depth <= 2;
    $bgDot = $node->branch_color ?: '#2B6466';
@endphp

<li class="ft-li" data-name="{{ mb_strtolower($node->full_name) }}">
    <div class="ft-row {{ $node->status === 'inactive' ? 'ft-inactive' : '' }}" style="border-right-color:{{ $bgDot }}">
        <div class="ft-info">
            @if($hasChildren)
                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 ft-toggle-btn" onclick="toggleFtBranch(this)">
                    <i class="bx {{ $isExpandedByDefault ? 'bx-minus' : 'bx-plus' }}"></i>
                </button>
            @else
                <span class="ft-dot-spacer">•</span>
            @endif
            <span class="ft-swatch" style="background:{{ $bgDot }}"></span>
            <strong>{{ $node->full_name }}</strong>
            @if($node->relation_type === 'spouse')<span class="badge bg-warning text-dark">زوج</span>@endif
            @if($node->gender === 'female')<span class="badge ft-female">أنثى</span>@endif
            @if($node->birth_date)<span class="badge bg-light text-dark border">م {{ $node->birth_date }}</span>@endif
            @if($node->is_deceased)
                <span class="badge bg-secondary">{{ $node->death_date ? 'و ' . $node->death_date : 'متوفى' }}</span>
            @else
                <span class="badge ft-alive">حي</span>
            @endif
            @if($hasChildren)<span class="badge bg-primary">{{ count($children) }}</span>@endif
            @if($node->status === 'inactive')<span class="badge bg-danger">مخفي</span>@endif
        </div>
        <div class="ft-actions">
            <a href="{{ route('add.family.member', ['parent_id' => $node->id]) }}" class="btn btn-sm btn-success py-0 px-2" title="إضافة ابن">+ ابن</a>
            <a href="{{ route('edit.family.member', $node->id) }}" class="btn btn-sm btn-info text-white py-0 px-2" title="تعديل"><i class="fa fa-pencil"></i></a>
            @if($node->status === 'active')
                <a href="{{ route('inactive.family.member', $node->id) }}" class="btn btn-sm btn-outline-primary py-0 px-2" title="إخفاء"><i class="fa-solid fa-eye"></i></a>
            @else
                <a href="{{ route('active.family.member', $node->id) }}" class="btn btn-sm btn-warning py-0 px-2" title="إظهار"><i class="fa-solid fa-eye-slash"></i></a>
            @endif
            @if(!$hasChildren)
                <a href="{{ route('delete.family.member', $node->id) }}" id="delete" class="btn btn-sm btn-danger py-0 px-2" title="حذف"><i class="fa fa-trash"></i></a>
            @endif
        </div>
    </div>
    @if($hasChildren)
        <ul class="ft-children-ul" style="display:{{ $isExpandedByDefault ? 'block' : 'none' }}">
            @foreach($children as $childNode)
                @include('admin.family_tree.partials.tree_node_item', [
                    'node' => $childNode,
                    'childrenByParent' => $childrenByParent,
                    'depth' => $depth + 1,
                ])
            @endforeach
        </ul>
    @endif
</li>
