@extends('_layouts.app')

@section('title')
    Trading Journey - {{ $total }}
@endsection

@section('content')
    <section class="content">
        <div class="box box-primary">
            <div class="box-body">
                <div class="row">
                    <div class="col-xs-12">
                        <form method="GET" action="{{ url('journey') }}" class="w-full md:w-1/2">
                                @csrf
                                <select class="form-control" name="select_journey_id" onchange="this.form.submit()">
                                    @foreach ($journeys as $journey)
                                        <option value="{{ $journey->id }}" {{ $select_journey && $select_journey->id == $journey->id ? "selected" : "" }}>{{ $journey->name }}</option>
                                    @endforeach
                                </select>
                        </form>
                        @if ($select_journey)
                            @include('journey.summary.snr')
                        @endif
                    </div>

                    @if ($select_journey)
                        <div class="col-xs-12 col-md-6" style="margin-top: 15px;">
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ url('calendar/'.$select_journey->id) }}" class="inline-flex items-center rounded-md bg-sky-600 px-3 py-2 text-white hover:bg-sky-500" target="_blank" rel="noopener" aria-label="Calendar" title="Calendar"><span class="fas fa-calendar"></span></a>
                                <a href="{{ url('journey/chart/'.$select_journey->id) }}" class="inline-flex items-center rounded-md bg-amber-600 px-3 py-2 text-white hover:bg-amber-500" target="_blank" rel="noopener" aria-label="Performance charts" title="Performance charts"><i class="fas fa-chart-line"></i></a>
                                <a href="{{ url('journey/'.$select_journey->id.'/a-plus') }}" class="inline-flex items-center rounded-md bg-emerald-600 px-3 py-2 text-white hover:bg-emerald-500" target="_blank" rel="noopener" aria-label="A+ setups" title="A+ setups"><span class="font-bold">A+</span></a>
                                <a href="{{ url('journey/'.$select_journey->id.'/other-setups') }}" class="inline-flex items-center rounded-md bg-violet-600 px-3 py-2 text-white hover:bg-violet-500" target="_blank" rel="noopener" aria-label="Setups other than A+" title="Setups other than A+"><span class="font-bold">> A+</span></a>
                            </div>
                            <div class="space-y-1 text-sm font-semibold text-rose-400" style="margin-top: 10px;">
                                <p>*** Execution Performance NOT Trading Performance ***</p>
                                <p>*** Drawdown is just an operating expense ***</p>
                                <p>*** Missing a setup won't blow your account, but chasing one will. ***</p>
                                <p>*** System Drawdown / Behavioral Drawdown ***</p>
                            </div>
                        </div>
                        <div class="col-xs-12 col-md-6" style="margin-top: 15px;">
                            <form id="note_from" method="POST" action="{{ url('journey/note') }}">
                                @csrf
                                <input type="hidden" name="journey_id" value="{{ $select_journey->id }}" />
                                <textarea class="form-control" name="note" rows="10" style="resize: vertical;">{{ $select_journey->note }}</textarea>
                            </form>
                            <div class="flex justify-end" style="margin-top: 8px;">
                                <button type="button" class="btn btn-primary"
                                    onClick="javascript: document.getElementById('note_from').submit();">
                                    <span class="fas fa-save"></span>
                                </button>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="row" style="margin-top: 15px;">
                    <div class="col-xs-12">
                        @php
                            if ($sort_direction == 'ASC') {
                                $sort_direction = 'DESC';
                            } else {
                                $sort_direction = 'ASC';
                            }

                            $select_journey_id = $select_journey ? $select_journey->id : 0;
                            $edit_journey_item_id = $edit_journey_item ? $edit_journey_item->id : 0;
                        @endphp

                        {{-- Add / Edit item form (kept inside table-responsive so its row scrolls too) --}}
                        <div class="table-responsive">
                            <div class="flex flex-wrap items-center justify-between gap-2" style="margin-bottom: 12px;">
                                @if (!$edit_journey_item)
                                    <button type="button" class="btn btn-primary" onclick="document.getElementById('journey-create-modal').showModal()">
                                        <span class="fas fa-plus"></span> Journey
                                    </button>
                                @endif
                                <form method="GET" action="{{ url('journey') }}" class="flex flex-wrap items-center gap-2" style="margin-left: auto;">
                                    <input type="hidden" name="select_journey_id" value="{{ $select_journey ? $select_journey->id : 0 }}" />
                                    <input type="search" name="keyword" class="form-control" style="width: 240px;" value="{{ $keyword }}" placeholder="ค้นหาคำใน note" aria-label="ค้นหาคำใน note" />
                                    <button type="submit" class="btn btn-primary"><span class="fas fa-search"></span> ค้นหา</button>
                                    @if ($keyword !== '')
                                        <a href="{{ url('journey?select_journey_id=' . ($select_journey ? $select_journey->id : 0)) }}" class="btn btn-default">ล้าง</a>
                                    @endif
                                </form>
                            </div>
                            <form id="journey-item-form" method="POST" action="{{ url('journey') }}" enctype="multipart/form-data">
                                @csrf
                                <input type="hidden" name="select_journey_id" value="{{ $select_journey ? $select_journey->id : 0 }}" />
                                <input type="hidden" name="edit_journey_item_id" value="{{ $edit_journey_item ? $edit_journey_item->id : 0  }}" />
                                <input type="hidden" name="page" value="{{ $journey_items->currentPage() }}" />
                            </form>
                            @if (!$edit_journey_item)
                                <dialog id="journey-create-modal" style="width: min(560px, calc(100% - 2rem)); max-height: 90vh; overflow: auto; border: 1px solid #4b5563; border-radius: .75rem; background: #1f2937; color: #e5e7eb; padding: 1.25rem;">
                                    <form method="dialog" style="text-align: right; margin-bottom: 8px;">
                                        <button type="submit" class="btn btn-default" aria-label="Close">&times;</button>
                                    </form>
                                    <h2 style="font-size: 1.25rem; font-weight: 600; margin: 0 0 1rem;">Create journey item</h2>
                                    <div style="display: grid; gap: 12px;">
                                        <label>Date<input type="text" name="date" form="journey-item-form" class="form-control" value="{{ $default_date }}" /></label>
                                        <label>Position<select class="form-control" name="position" form="journey-item-form" style="color: #15803d; font-weight: bold;" onchange="this.style.color = this.options[this.selectedIndex].dataset.color;"><option value="BUY" data-color="#15803d" style="color: #15803d;" selected>BUY</option><option value="SELL" data-color="#dc2626" style="color: #dc2626;">SELL</option></select></label>
                                        <label>Result<select class="form-control" name="result_r1" form="journey-item-form" style="color: #15803d; font-weight: bold;" onchange="this.style.color = this.options[this.selectedIndex].dataset.color;"><option value="WIN" data-color="#15803d" style="color: #15803d;" selected>WIN</option><option value="LOSS" data-color="#dc2626" style="color: #dc2626;">LOSS</option></select></label>
                                        @php $grade_colors = ['A+' => '#15803d', 'A' => '#2563eb', 'B' => '#0f766e', 'C' => '#ca8a04', 'D' => '#ea580c', 'F' => '#dc2626']; @endphp
                                        <label>Grade<select name="grade" form="journey-item-form" class="form-control" style="color: #15803d; font-weight: bold;" onchange="this.style.color = this.options[this.selectedIndex].dataset.color;">@foreach ($grade_colors as $grade => $color)<option value="{{ $grade }}" data-color="{{ $color }}" style="color: {{ $color }};" {{ $grade == 'A+' ? 'selected' : '' }}>{{ $grade }}</option>@endforeach</select></label>
                                        @php $session_colors = ['Asia' => '#8B3A1A', 'London' => '#1E4FA3', 'London & NY' => '#7A1E4A', 'NY' => '#8A7A1E']; @endphp
                                        <label>Session<select name="entry_session" form="journey-item-form" class="form-control" style="color: #7A1E4A; font-weight: bold;" onchange="this.style.color = this.options[this.selectedIndex].dataset.color;">
                                            <option value="" data-color="#9ca3af" style="color: #9ca3af;">-- Select session --</option>
                                            @foreach ($session_colors as $session => $color)
                                                <option value="{{ $session }}" data-color="{{ $color }}" style="color: {{ $color }};" {{ $session === 'London & NY' ? 'selected' : '' }}>{{ $session }}</option>
                                            @endforeach
                                        </select></label>
                                        <input type="hidden" name="has_news" value="0" form="journey-item-form" />
                                        <label class="journey-news-checkbox" style="display: flex; align-items: center; gap: 8px;"><input type="checkbox" name="has_news" value="1" form="journey-item-form" /> News</label>
                                        <label>Image<input type="text" name="image" form="journey-item-form" class="form-control" /></label>
                                        <label>Note<textarea class="form-control" name="note" form="journey-item-form" rows="4"></textarea></label>
                                    </div>
                                    <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 1rem;">
                                        <button type="button" class="btn btn-default" onclick="document.getElementById('journey-create-modal').close()">Cancel</button>
                                        <button type="submit" form="journey-item-form" class="btn btn-primary"><span class="fas fa-save"></span> Save</button>
                                    </div>
                                </dialog>
                            @endif
                            <table class="table table-bordered table-striped" style="width: 100%; min-width: 700px;">
                                <tbody>
                                        @if ($edit_journey_item)
                                        <tr>
                                            <td style="min-width: 130px;">
                                                <input type="text" name="date" form="journey-item-form" class="form-control" value="{{ $edit_journey_item ? $edit_journey_item->date : $default_date }}" />
                                            </td>
                                            <td width="100px">
                                                <select class="form-control" name="position" form="journey-item-form" style="color: {{ $edit_journey_item && $edit_journey_item->position == 'SELL' ? '#dc2626' : '#15803d' }}; font-weight: bold;" onchange="this.style.color = this.options[this.selectedIndex].dataset.color;">
                                                    <option value="BUY" data-color="#15803d" style="color: #15803d;" {{ !$edit_journey_item || $edit_journey_item->position == 'BUY' ? 'selected' : '' }}>BUY</option>
                                                    <option value="SELL" data-color="#dc2626" style="color: #dc2626;" {{ $edit_journey_item && $edit_journey_item->position == 'SELL' ? 'selected' : '' }}>SELL</option>
                                                </select>
                                            </td>
                                            <td width="100px">
                                                <select class="form-control" name="result_r1" form="journey-item-form" style="color: {{ $edit_journey_item && $edit_journey_item->result_r1 == 'LOSS' ? '#dc2626' : '#15803d' }}; font-weight: bold;" onchange="this.style.color = this.options[this.selectedIndex].dataset.color;">
                                                    <option value="WIN" data-color="#15803d" style="color: #15803d;" {{ !$edit_journey_item || $edit_journey_item->result_r1 == 'WIN' ? 'selected' : '' }}>WIN</option>
                                                    <option value="LOSS" data-color="#dc2626" style="color: #dc2626;" {{ $edit_journey_item && $edit_journey_item->result_r1 == 'LOSS' ? 'selected' : '' }}>LOSS</option>
                                                </select>
                                            </td>
                                            <td>
                                                @php
                                                    $grade_colors = ['A+' => '#15803d', 'A' => '#2563eb', 'B' => '#0f766e', 'C' => '#ca8a04', 'D' => '#ea580c', 'F' => '#dc2626'];
                                                    $current_grade = $edit_journey_item && isset($grade_colors[$edit_journey_item->grade]) ? $edit_journey_item->grade : 'A+';
                                                @endphp
                                                <select name="grade" form="journey-item-form" class="form-control" style="color: {{ $grade_colors[$current_grade] }}; font-weight: bold;" onchange="this.style.color = this.options[this.selectedIndex].dataset.color;">
                                                    @foreach ($grade_colors as $grade => $color)
                                                        <option value="{{ $grade }}" data-color="{{ $color }}" style="color: {{ $color }};" {{ $current_grade == $grade ? 'selected' : '' }}>{{ $grade }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            @php
                                                $session_colors = ['Asia' => '#8B3A1A', 'London' => '#1E4FA3', 'London & NY' => '#7A1E4A', 'NY' => '#8A7A1E'];
                                                $current_session = $edit_journey_item->entry_session === 'London + NY'
                                                    ? 'London & NY'
                                                    : $edit_journey_item->entry_session;
                                                $current_session = $current_session ?: 'London & NY';
                                                $session_color = $session_colors[$current_session] ?? '#9ca3af';
                                            @endphp
                                            <td style="min-width: 130px;">
                                                <select name="entry_session" form="journey-item-form" class="form-control" style="color: {{ $session_color }}; font-weight: bold;" onchange="this.style.color = this.options[this.selectedIndex].dataset.color;">
                                                    <option value="" data-color="#9ca3af" style="color: #9ca3af;" {{ $current_session === '' ? 'selected' : '' }}>-- Select session --</option>
                                                    @foreach ($session_colors as $session => $color)
                                                        <option value="{{ $session }}" data-color="{{ $color }}" style="color: {{ $color }};" {{ $current_session === $session ? 'selected' : '' }}>{{ $session }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td style="white-space: nowrap;">
                                                <input type="hidden" name="has_news" value="0" form="journey-item-form" />
                                                <label class="journey-news-checkbox" style="display: flex; align-items: center; gap: 6px; margin: 0;"><input type="checkbox" name="has_news" value="1" form="journey-item-form" {{ $edit_journey_item && $edit_journey_item->has_news ? 'checked' : '' }} /> News</label>
                                            </td>
                                            <td colspan="2">
                                                {{-- <input type="file" name="image" /> --}}
                                                <input type="text" name="image" form="journey-item-form" class="form-control" value="{{ $edit_journey_item ? $edit_journey_item->image : '' }}" />
                                            </td>
                                            <td></td>
                                            <td style="white-space: nowrap;">
                                                <button type="submit" form="journey-item-form" class="btn btn-primary">
                                                    <span class="fas fa-save"></span>
                                                </button>
                                                @if ($edit_journey_item)
                                                    <a href="{{ url('journey/' . $select_journey->id . '?page=' . $journey_items->currentPage()) }}" class="btn btn-danger">
                                                        <i class="fa fa-window-close" aria-hidden="true"></i>
                                                    </a>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td colspan="10">
                                                <textarea class="form-control" name="note" form="journey-item-form" rows="3">{{ $edit_journey_item ? $edit_journey_item->note : '' }}</textarea>
                                            </td>
                                        </tr>
                                        @endif
                                    <tr>
                                        <th>Date</th>
                                        <th>Position</th>
                                        <th>Result</th>
                                        <th>Grade</th>
                                        <th>Session</th>
                                        <th>News</th>
                                        <th>Image</th>
                                        <th colspan="2">Note</th>
                                        <th></th>
                                    </tr>
                                    @foreach ($journey_items as $item)
                                        @if ($edit_journey_item && $edit_journey_item->id == $item->id)
                                        @php
                                            $is_edit = true;
                                        @endphp
                                        @else
                                        @php
                                            $is_edit = false;
                                        @endphp
                                        @endif
                                        <tr>
                                            <td>{!! $item->ddate !!}</td>
                                            <td>{!! $item->dposition !!}</td>
                                            <td>{!! $item->dresult_r1 !!}</td>
                                            <td>{!! $item->dgrade !!}</td>
                                            <td>{!! $item->dentry_session !!}</td>
                                            <td style="color: #22c55e; font-weight: bold;">{{ $item->has_news ? '✓' : '' }}</td>
                                            <td>
                                                <a href="{{ url('journey/image/'.$select_journey->id.'/'.$item->id) }}" target="_blank">
                                                    <img src="{{ $item->dimage }}" width="50px" title="{{ $item->note }}" />
                                                </a>
                                            </td>
                                            <td colspan="2">{!! nl2br(e($item->note)) !!}</td>
                                            <td style="white-space: nowrap;">
                                                @if (!$is_edit)
                                                    <a href="{{ url('journey/' . $select_journey->id . "/" . $item->id . '?page=' . $journey_items->currentPage()) }}" class="btn btn-success">
                                                        <span class="fas fa-edit"></span>
                                                    </a>
                                                    <a href="{{ url("journey/delete/" . $select_journey->id . "/" . $item->id) }}" class="btn btn-danger" onclick="return confirm('Are you sure?')">
                                                        <span class="fas fa-trash"></span>
                                                    </a>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="text-center text-sm-right" style="overflow-x: auto;">
                            {{ $journey_items->appends([
                                'select_journey_id' => $select_journey ? $select_journey->id : 0,
                                'keyword' => $keyword,
                            ])->links() }}
                        </div>
                        <br />
                        @if (isset($page) && $page < $last_page)
                            <div class="text-center text-sm-right">
                                <a href="{{ url('journey?select_journey_id=' . $select_journey->id . '&page=' . $last_page . '&keyword=' . urlencode($keyword)) }}" rel="next" class="btn btn-default">
                                    Last »
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

<style>
    .journey-news-checkbox {
        width: fit-content;
        padding: 8px 12px;
        border: 1px solid #475569;
        border-radius: 8px;
        background: #111827;
        color: #e5e7eb;
        font-weight: 600;
        cursor: pointer;
        transition: border-color .15s ease, background-color .15s ease;
    }

    .journey-news-checkbox:hover {
        border-color: #22c55e;
        background: #17251d;
    }

    .journey-news-checkbox input[type="checkbox"] {
        width: 18px;
        height: 18px;
        margin: 0;
        accent-color: #22c55e;
        cursor: pointer;
    }

    .journey-news-checkbox:has(input:checked) {
        border-color: #22c55e;
        color: #86efac;
    }
</style>
