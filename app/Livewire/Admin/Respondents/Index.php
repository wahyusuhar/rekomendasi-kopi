<?php

namespace App\Livewire\Admin\Respondents;

use App\Models\Respondent;
use App\Models\Segment;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Responden')]
class Index extends Component
{
    use WithPagination;

    private const PER_PAGE = 20;

    public const DELETE_ALL_PHRASE = 'HAPUS';

    #[Url(as: 'cari', except: '')]
    public string $search = '';

    #[Url(as: 'segmen', except: '')]
    public string $segment = '';

    #[Url(except: '')]
    public string $status = '';

    public ?int $deletingId = null;

    public bool $confirmingDeleteAll = false;

    public string $deleteAllConfirmation = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'segment', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'segment', 'status');
        $this->resetPage();
    }

    public function confirmDelete(Respondent $respondent): void
    {
        $this->deletingId = $respondent->id;
    }

    public function delete(): void
    {
        $respondent = Respondent::findOrFail($this->deletingId);
        $respondent->delete();

        $this->closeModal();
        $this->dispatch('notify', message: "Responden {$respondent->code} dihapus.");
    }

    public function confirmDeleteAll(): void
    {
        $this->resetValidation();
        $this->deleteAllConfirmation = '';
        $this->confirmingDeleteAll = true;
    }

    public function deleteAll(): void
    {
        $this->validate(
            ['deleteAllConfirmation' => ['required', 'in:'.self::DELETE_ALL_PHRASE]],
            ['deleteAllConfirmation.required' => 'Ketik '.self::DELETE_ALL_PHRASE.' untuk melanjutkan.',
                'deleteAllConfirmation.in' => 'Ketik '.self::DELETE_ALL_PHRASE.' dengan huruf kapital.'],
        );

        $count = DB::transaction(fn () => Respondent::query()->delete());

        $this->closeModal();
        $this->resetFilters();
        $this->dispatch('notify', message: "{$count} responden dihapus. Kode responden berikutnya mulai dari R-001.");
    }

    public function closeModal(): void
    {
        $this->deletingId = null;
        $this->confirmingDeleteAll = false;
        $this->deleteAllConfirmation = '';
        $this->resetValidation();
    }

    public function render()
    {
        $search = trim($this->search);

        $respondents = Respondent::query()
            ->with(['segment', 'recommendations' => fn ($query) => $query->where('rank', 1)->with('coffee')])
            ->withExists('satisfactionAnswers')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('code', 'like', "%{$search}%")
                ->orWhere('initials', 'like', "%{$search}%")))
            ->when($this->segment !== '', fn ($query) => $query->where('segment_id', $this->segment))
            ->when($this->status === 'sudah', fn ($query) => $query->has('satisfactionAnswers'))
            ->when($this->status === 'belum', fn ($query) => $query->doesntHave('satisfactionAnswers'))
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        return view('livewire.admin.respondents.index', [
            'respondents' => $respondents,
            'segments' => Segment::orderBy('priority')->get(['id', 'name']),
            'totalCount' => Respondent::count(),
            'deleting' => $this->deletingId ? Respondent::find($this->deletingId) : null,
            'filtered' => $search !== '' || $this->segment !== '' || $this->status !== '',
        ]);
    }
}
