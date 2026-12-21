{{--
    Panel edukasi rasa di bawah pilihan angka halaman Selera.
    education: ['penjelasan', 'perhatian', 'saran'] dari TasteEducationService, atau null jika belum memilih.
    Pembungkus aria-live selalu ada agar pembaca layar membacakan panel saat muncul atau berganti.
--}}
@props(['id', 'education' => null])

<div id="{{ $id }}-education" aria-live="polite">
    @if ($education)
        <dl class="mt-4 grid gap-3 rounded-[12px] border border-night-line bg-night-surface p-4 sm:p-5">
            @foreach (['penjelasan' => 'Penjelasan', 'perhatian' => 'Perlu diperhatikan', 'saran' => 'Saran'] as $key => $title)
                <div>
                    <dt class="text-[13px] font-bold text-night-caramel">{{ $title }}</dt>
                    <dd class="mt-1 text-sm leading-normal text-night-muted">{{ $education[$key] }}</dd>
                </div>
            @endforeach
        </dl>
    @endif
</div>
