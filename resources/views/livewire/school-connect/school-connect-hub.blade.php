<div class="-m-3 sm:-m-5" x-data="{ mobileChat: @entangle('selectedConversationId').live, emojiOpen: false }"
     x-on:school-connect-message-sent.window="$nextTick(() => document.getElementById('school-connect-bottom')?.scrollIntoView())"
     x-on:school-connect-message-received.window="$nextTick(() => document.getElementById('school-connect-bottom')?.scrollIntoView())">
    @if(session()->has('success'))
        <div class="m-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>
    @endif

    <div class="flex h-[calc(100dvh-7.5rem)] min-h-[34rem] overflow-hidden border border-slate-200 bg-white shadow-sm sm:rounded-2xl">
        <aside class="w-full shrink-0 border-r border-slate-200 bg-slate-50/70 md:w-80 lg:w-96" :class="mobileChat ? 'hidden md:flex' : 'flex'">
            <div class="flex min-w-0 flex-1 flex-col">
                <div class="border-b border-slate-200 bg-white p-4">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <img class="h-10 w-10 rounded-full object-cover ring-2 ring-cyan-100" src="{{ auth()->user()->profile_photo_url }}" alt="">
                            <div class="min-w-0"><h1 class="truncate text-base font-black text-slate-950">School Connect</h1><p class="text-xs font-semibold text-emerald-600"><span class="mr-1 inline-block h-2 w-2 rounded-full bg-emerald-500"></span>Connected</p></div>
                        </div>
                        <button wire:click="$set('showPreferences', true)" class="grid h-10 w-10 place-items-center rounded-xl text-slate-600 hover:bg-slate-100" title="Notification and privacy preferences"><i class="fas fa-gear"></i></button>
                        @can('create school connect conversations')
                            <button wire:click="$set('showNewConversation', true)" class="grid h-10 w-10 place-items-center rounded-xl bg-cyan-700 text-white hover:bg-cyan-800" title="New private conversation"><i class="fas fa-pen-to-square"></i></button>
                        @endcan
                    </div>
                    <div class="relative mt-4"><i class="fas fa-search absolute left-3 top-3 text-xs text-slate-400"></i><input wire:model.live.debounce.300ms="search" class="w-full rounded-xl border border-slate-200 bg-slate-100 py-2.5 pl-9 pr-3 text-sm focus:border-cyan-500 focus:bg-white focus:ring-cyan-500" placeholder="Search conversations"></div>
                    <div class="mt-3 flex gap-1 overflow-x-auto pb-1">
                        @foreach(['all' => 'All', 'unread' => 'Unread', 'group' => 'Groups', 'private' => 'Private', 'announcement' => 'Announcements'] as $key => $label)
                            <button wire:click="$set('filter', '{{ $key }}')" class="whitespace-nowrap rounded-full px-3 py-1.5 text-xs font-bold {{ $filter === $key ? 'bg-cyan-700 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200' }}">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
                <div class="flex-1 overflow-y-auto">
                    @forelse($this->conversations as $conversation)
                        @php($last = $conversation->messages()->with('sender')->latest('id')->first())
                        <button wire:key="conversation-{{ $conversation->id }}" wire:click="selectConversation({{ $conversation->id }})" class="flex w-full gap-3 border-b border-slate-100 px-4 py-3 text-left hover:bg-white {{ $selectedConversationId === $conversation->id ? 'border-l-4 border-l-cyan-600 bg-white' : '' }}">
                            <div class="grid h-12 w-12 shrink-0 place-items-center overflow-hidden rounded-full {{ $conversation->type === 'announcement' ? 'bg-amber-100 text-amber-700' : ($conversation->type === 'group' ? 'bg-cyan-100 text-cyan-700' : 'bg-slate-200 text-slate-600') }}">
                                @if($conversation->avatar)<img class="h-full w-full object-cover" src="{{ $conversation->avatar->preview_url }}" alt="">@else<i class="fas {{ $conversation->type === 'announcement' ? 'fa-bullhorn' : ($conversation->type === 'group' ? 'fa-users' : 'fa-user') }}"></i>@endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2"><p class="truncate text-sm font-black text-slate-900">{{ $this->displayName($conversation) }}</p><span class="shrink-0 text-[10px] text-slate-400">{{ $last?->created_at?->shortAbsoluteDiffForHumans() }}</span></div>
                                <div class="mt-1 flex items-center justify-between gap-2"><p class="truncate text-xs {{ $conversation->unread_count ? 'font-bold text-slate-800' : 'text-slate-500' }}">@if($last?->sender_id === auth()->id())<i class="fas fa-check-double mr-1 text-cyan-600"></i>@endif{{ $last?->body ?: ($last ? 'Attachment' : 'No messages yet') }}</p>@if($conversation->unread_count)<span class="grid min-w-5 place-items-center rounded-full bg-cyan-600 px-1.5 py-0.5 text-[10px] font-black text-white">{{ min(99, $conversation->unread_count) }}</span>@endif</div>
                            </div>
                        </button>
                    @empty
                        <div class="px-6 py-14 text-center"><i class="far fa-comments text-4xl text-slate-300"></i><p class="mt-3 text-sm font-bold text-slate-600">No conversations found</p><p class="mt-1 text-xs text-slate-400">Your verified school groups will appear here.</p></div>
                    @endforelse
                </div>
            </div>
        </aside>

        <main class="min-w-0 flex-1 flex-col bg-[#f8fafc]" :class="mobileChat ? 'flex' : 'hidden md:flex'">
            @if($this->selectedConversation)
                <header class="flex h-16 shrink-0 items-center gap-3 border-b border-slate-200 bg-white px-3 sm:px-5">
                    <button x-on:click="mobileChat = null; $wire.set('selectedConversationId', null)" class="grid h-9 w-9 place-items-center rounded-full text-slate-600 hover:bg-slate-100 md:hidden" aria-label="Back"><i class="fas fa-arrow-left"></i></button>
                    <div class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-cyan-100 text-cyan-700"><i class="fas {{ $this->selectedConversation->type === 'announcement' ? 'fa-bullhorn' : ($this->selectedConversation->type === 'group' ? 'fa-users' : 'fa-user') }}"></i></div>
                    <button wire:click="$toggle('showInfo')" class="min-w-0 flex-1 text-left"><h2 class="truncate text-sm font-black text-slate-950">{{ $this->displayName($this->selectedConversation) }}</h2><p class="truncate text-xs text-slate-500">{{ $this->selectedConversation->type === 'private' ? 'Private school conversation' : $this->selectedConversation->activeMembers->count().' members' }}</p></button>
                    <button wire:click="$toggle('showInfo')" class="grid h-9 w-9 place-items-center rounded-full text-slate-600 hover:bg-slate-100" title="Conversation information"><i class="fas fa-circle-info"></i></button>
                </header>

                <div id="school-connect-messages" class="flex-1 overflow-y-auto px-3 py-5 sm:px-6">
                    @if($this->conversationMessages->count() >= $messageLimit)<div class="mb-4 text-center"><button wire:click="loadOlder" class="rounded-full bg-white px-4 py-2 text-xs font-bold text-cyan-700 shadow-sm ring-1 ring-slate-200">Load older messages</button></div>@endif
                    <div class="mx-auto max-w-4xl space-y-2">
                        @php($previousDate = null)
                        @foreach($this->conversationMessages as $item)
                            @if($previousDate !== $item->created_at->toDateString())
                                <div class="flex items-center gap-3 py-3"><div class="h-px flex-1 bg-slate-200"></div><span class="rounded-full bg-white px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-500 shadow-sm">{{ $item->created_at->isToday() ? 'Today' : ($item->created_at->isYesterday() ? 'Yesterday' : $item->created_at->format('M j, Y')) }}</span><div class="h-px flex-1 bg-slate-200"></div></div>
                                @php($previousDate = $item->created_at->toDateString())
                            @endif
                            @php($mine = $item->sender_id === auth()->id())
                            <div wire:key="message-{{ $item->id }}" class="group flex {{ $mine ? 'justify-end' : 'justify-start' }}">
                                <div class="max-w-[88%] sm:max-w-[72%]">
                                    @unless($mine)<p class="mb-1 px-1 text-[11px] font-black text-cyan-700">{{ $item->sender?->name ?: 'Former user' }}</p>@endunless
                                    <div class="relative rounded-2xl px-3.5 py-2.5 shadow-sm {{ $mine ? 'rounded-br-md bg-cyan-700 text-white' : 'rounded-bl-md border border-slate-200 bg-white text-slate-800' }}">
                                        @if($item->replyTo)<button wire:click="prepareReply({{ $item->replyTo->id }})" class="mb-2 block w-full rounded-lg border-l-4 {{ $mine ? 'border-cyan-200 bg-cyan-800/50' : 'border-cyan-500 bg-slate-50' }} px-2 py-1.5 text-left text-xs"><span class="block font-bold">{{ $item->replyTo->sender?->name }}</span><span class="block truncate opacity-80">{{ $item->replyTo->body ?: 'Attachment' }}</span></button>@endif
                                        @if($item->isDeleted())<p class="text-sm italic opacity-70"><i class="fas fa-ban mr-1"></i>This message was deleted.</p>@else
                                            @if($item->body)<p class="whitespace-pre-wrap break-words text-sm leading-relaxed">{{ $item->body }}</p>@endif
                                            @if($item->attachments->isNotEmpty())
                                                <div class="mt-2 grid gap-2 {{ $item->attachments->count() > 1 ? 'grid-cols-2' : '' }}">
                                                    @foreach($item->attachments as $attachment)
                                                        @if(str_starts_with($attachment->mediaAsset->mime_type, 'image/'))
                                                            <a href="{{ $attachment->mediaAsset->url }}" target="_blank" class="overflow-hidden rounded-xl"><img class="max-h-72 w-full object-cover" src="{{ $attachment->mediaAsset->preview_url }}" alt="{{ $attachment->mediaAsset->original_name }}"></a>
                                                        @else
                                                            <a href="{{ $attachment->mediaAsset->url }}" class="flex items-center gap-3 rounded-xl {{ $mine ? 'bg-cyan-800/60' : 'bg-slate-100' }} p-3"><i class="fas fa-file-lines text-xl"></i><span class="min-w-0"><span class="block truncate text-xs font-bold">{{ $attachment->mediaAsset->original_name }}</span><span class="text-[10px] opacity-70">{{ number_format($attachment->mediaAsset->file_size / 1024, 0) }} KB</span></span></a>
                                                        @endif
                                                    @endforeach
                                                </div>
                                            @endif
                                        @endif
                                        <div class="mt-1.5 flex items-center justify-end gap-1 text-[9px] opacity-70"><span>{{ $item->created_at->format('g:i A') }}</span>@if($item->edited_at)<span>· edited</span>@endif @if($mine)<i class="fas fa-check-double {{ $item->reads->where('user_id', '!=', auth()->id())->isNotEmpty() ? 'text-sky-200' : '' }}"></i>@endif</div>
                                    </div>
                                    @if(!$item->isDeleted())
                                        <div class="mt-1 flex flex-wrap items-center gap-1 {{ $mine ? 'justify-end' : '' }}">
                                            @foreach($item->reactions->groupBy('reaction') as $reaction => $items)<button wire:click="react({{ $item->id }}, '{{ $reaction }}')" class="rounded-full border border-slate-200 bg-white px-2 py-0.5 text-xs shadow-sm">{{ $reaction }} {{ $items->count() }}</button>@endforeach
                                            <div class="relative" x-data="{ open: false }"><button x-on:click="open=!open" class="opacity-0 transition group-hover:opacity-100 text-xs text-slate-500"><i class="far fa-face-smile"></i></button><div x-cloak x-show="open" x-on:click.outside="open=false" class="absolute bottom-6 z-20 flex rounded-full border border-slate-200 bg-white p-1 shadow-xl {{ $mine ? 'right-0' : 'left-0' }}">@foreach(config('school-connect.reactions') as $reaction)<button wire:click="react({{ $item->id }}, '{{ $reaction }}')" x-on:click="open=false" class="p-1 text-base hover:scale-125">{{ $reaction }}</button>@endforeach</div></div>
                                            <button wire:click="prepareReply({{ $item->id }})" class="opacity-0 transition group-hover:opacity-100 text-xs font-bold text-slate-500">Reply</button>
                                            @if($mine && $item->created_at->gte(now()->subMinutes(config('school-connect.edit_window_minutes'))))<button wire:click="prepareEdit({{ $item->id }})" class="opacity-0 transition group-hover:opacity-100 text-xs font-bold text-slate-500">Edit</button>@endif
                                            @if($mine)<button wire:click="deleteMessage({{ $item->id }})" wire:confirm="Delete this message?" class="opacity-0 transition group-hover:opacity-100 text-xs font-bold text-rose-600">Delete</button>@endif
                                            @unless($mine)<button wire:click="prepareReport({{ $item->id }})" class="opacity-0 transition group-hover:opacity-100 text-xs font-bold text-rose-600">Report</button>@endunless
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                        <div id="school-connect-bottom"></div>
                    </div>
                </div>

                <footer class="shrink-0 border-t border-slate-200 bg-white p-3 sm:p-4" x-data="{ typingTimer: null }" x-on:school-connect-clear-typing.window="clearTimeout(typingTimer); typingTimer=setTimeout(() => $wire.set('typingName',''), 1800)">
                    @if($typingName)<p class="mx-auto mb-1 max-w-4xl px-14 text-[11px] font-semibold text-cyan-700">{{ $typingName }} is typing…</p>@endif
                    @if($canPost)
                        <form wire:submit="sendMessage" class="mx-auto max-w-4xl">
                            @if($replyToId)
                                @php($reply = $this->conversationMessages->firstWhere('id', $replyToId))
                                <div class="mb-2 flex items-center justify-between rounded-xl border-l-4 border-cyan-600 bg-cyan-50 px-3 py-2 text-xs"><div class="min-w-0"><p class="font-black text-cyan-800">Replying to {{ $reply?->sender?->name }}</p><p class="truncate text-slate-600">{{ $reply?->body ?: 'Attachment' }}</p></div><button type="button" wire:click="$set('replyToId', null)" class="p-2"><i class="fas fa-times"></i></button></div>
                            @endif
                            @if($attachments)<div class="mb-2 flex flex-wrap gap-2">@foreach($attachments as $file)<span class="rounded-lg bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-600"><i class="fas fa-paperclip mr-1"></i>{{ $file->getClientOriginalName() }}</span>@endforeach<button type="button" wire:click="$set('attachments', [])" class="text-xs font-bold text-rose-600">Clear</button></div>@endif
                            <div class="flex items-end gap-2">
                                <label class="grid h-11 w-11 shrink-0 cursor-pointer place-items-center rounded-full text-slate-500 hover:bg-slate-100"><i class="fas fa-paperclip"></i><input wire:model="attachments" multiple type="file" accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.ppt,.pptx,.txt" class="hidden"></label>
                                <textarea wire:model="message" wire:input.debounce.500ms="typing" x-on:keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); $wire.sendMessage(); }" rows="1" class="max-h-32 min-h-11 flex-1 resize-none rounded-2xl border border-slate-200 bg-slate-100 px-4 py-3 text-sm focus:border-cyan-500 focus:bg-white focus:ring-cyan-500" placeholder="Write a message…"></textarea>
                                <button type="submit" wire:loading.attr="disabled" class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-cyan-700 text-white hover:bg-cyan-800 disabled:opacity-50"><i class="fas fa-paper-plane"></i></button>
                            </div>
                            @error('message')<p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>@enderror @error('attachments.*')<p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>@enderror
                            <p class="mt-1 px-14 text-[10px] text-slate-400">Enter to send · Shift + Enter for a new line</p>
                        </form>
                    @else
                        <p class="mx-auto max-w-4xl rounded-xl bg-amber-50 px-4 py-3 text-center text-xs font-bold text-amber-800">Only authorised members can post in this conversation.</p>
                    @endif
                </footer>
            @else
                <div class="grid flex-1 place-items-center p-8 text-center"><div><div class="mx-auto grid h-20 w-20 place-items-center rounded-full bg-cyan-50 text-3xl text-cyan-700"><i class="far fa-comments"></i></div><h2 class="mt-5 text-xl font-black text-slate-900">Welcome to School Connect</h2><p class="mx-auto mt-2 max-w-sm text-sm text-slate-500">Choose a verified conversation to securely connect with your school community.</p></div></div>
            @endif
        </main>

        @if($showInfo && $this->selectedConversation)
            <aside class="hidden w-80 shrink-0 overflow-y-auto border-l border-slate-200 bg-white p-5 xl:block">
                <div class="text-center"><div class="mx-auto grid h-20 w-20 place-items-center rounded-full bg-cyan-100 text-2xl text-cyan-700"><i class="fas fa-users"></i></div><h3 class="mt-3 font-black text-slate-900">{{ $this->displayName($this->selectedConversation) }}</h3><p class="mt-1 text-xs leading-relaxed text-slate-500">{{ $this->selectedConversation->description ?: 'A secure School Connect conversation.' }}</p></div>
                <div class="mt-6 border-t border-slate-100 pt-5"><h4 class="text-xs font-black uppercase tracking-wider text-slate-500">Members · {{ $this->selectedConversation->activeMembers->count() }}</h4><div class="mt-3 space-y-3">@foreach($this->selectedConversation->activeMembers->take(30) as $member)<div class="flex items-center gap-3"><img class="h-9 w-9 rounded-full object-cover" src="{{ $member->user->profile_photo_url }}" alt=""><div class="min-w-0"><p class="truncate text-sm font-bold text-slate-800">{{ $member->user->name }}</p><p class="text-[10px] uppercase text-slate-400">{{ $member->role }}</p></div></div>@endforeach</div></div>
            </aside>
        @endif
    </div>

    @if($showNewConversation)
        <div class="fixed inset-0 z-50 grid place-items-center bg-slate-950/50 p-4" wire:click.self="$set('showNewConversation', false)"><div class="w-full max-w-lg rounded-2xl bg-white p-5 shadow-2xl"><div class="flex items-center justify-between"><div><h2 class="text-lg font-black text-slate-900">New private conversation</h2><p class="text-xs text-slate-500">Only school-authorised contacts are shown.</p></div><button wire:click="$set('showNewConversation', false)" class="p-2 text-slate-500"><i class="fas fa-times"></i></button></div><input wire:model.live.debounce.250ms="newConversationSearch" class="mt-4 w-full rounded-xl border-slate-200 bg-slate-100" placeholder="Search by name"><div class="mt-3 max-h-80 overflow-y-auto">@forelse($this->privateCandidates as $candidate)<button wire:click="startPrivate({{ $candidate->id }})" class="flex w-full items-center gap-3 rounded-xl p-3 text-left hover:bg-slate-50"><img class="h-11 w-11 rounded-full object-cover" src="{{ $candidate->profile_photo_url }}" alt=""><div><p class="text-sm font-black text-slate-800">{{ $candidate->name }}</p><p class="text-xs capitalize text-slate-500">{{ $candidate->roles->pluck('name')->join(', ') }}</p></div></button>@empty<p class="py-10 text-center text-sm text-slate-500">No authorised contacts match this search.</p>@endforelse</div>@error('newConversation')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror</div></div>
    @endif

    @if($reportMessageId)
        <div class="fixed inset-0 z-50 grid place-items-center bg-slate-950/50 p-4"><form wire:submit="submitReport" class="w-full max-w-md rounded-2xl bg-white p-5 shadow-2xl"><h2 class="text-lg font-black text-slate-900">Report message</h2><p class="mt-1 text-xs text-slate-500">Your report is private and will be reviewed by authorised school moderators.</p><select wire:model="reportReason" class="mt-4 w-full rounded-xl border-slate-200"><option value="inappropriate">Inappropriate content</option><option value="bullying">Bullying or harassment</option><option value="spam">Spam</option><option value="privacy">Privacy concern</option><option value="other">Other</option></select><textarea wire:model="reportDetails" rows="4" class="mt-3 w-full rounded-xl border-slate-200" placeholder="Optional details"></textarea><div class="mt-4 flex justify-end gap-2"><button type="button" wire:click="$set('reportMessageId', null)" class="rounded-xl px-4 py-2 text-sm font-bold text-slate-600">Cancel</button><button class="rounded-xl bg-rose-700 px-4 py-2 text-sm font-black text-white">Send report</button></div></form></div>
    @endif

    @if($editingMessageId)
        <div class="fixed inset-0 z-50 grid place-items-center bg-slate-950/50 p-4"><form wire:submit="saveEdit" class="w-full max-w-lg rounded-2xl bg-white p-5 shadow-2xl"><h2 class="text-lg font-black text-slate-900">Edit message</h2><p class="mt-1 text-xs text-slate-500">Messages can be edited for {{ config('school-connect.edit_window_minutes') }} minutes after sending.</p><textarea wire:model="editingMessageBody" rows="5" class="mt-4 w-full rounded-xl @error('editingMessageBody') border-rose-500 @else border-slate-200 @enderror"></textarea>@error('editingMessageBody')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror<div class="mt-4 flex justify-end gap-2"><button type="button" wire:click="$set('editingMessageId', null)" class="rounded-xl px-4 py-2 text-sm font-bold text-slate-600">Cancel</button><button class="rounded-xl bg-cyan-700 px-4 py-2 text-sm font-black text-white">Save changes</button></div></form></div>
    @endif

    @if($showPreferences)
        <div class="fixed inset-0 z-50 grid place-items-center bg-slate-950/50 p-4"><form wire:submit="savePreferences" class="w-full max-w-lg rounded-2xl bg-white p-5 shadow-2xl"><div class="flex items-center justify-between"><div><h2 class="text-lg font-black text-slate-900">Notifications & privacy</h2><p class="text-xs text-slate-500">Choose which School Connect updates are non-essential for you.</p></div><button type="button" wire:click="$set('showPreferences', false)" class="p-2 text-slate-500"><i class="fas fa-times"></i></button></div><div class="mt-5 space-y-3">@foreach([['notifyPrivateMessages','Private message notifications'],['notifyGroupMessages','Group message notifications'],['notifyMentions','Mention and reply notifications'],['notifyAnnouncements','Important announcement notifications'],['pushEnabled','PWA push notifications']] as [$model,$label])<label class="flex items-center justify-between gap-4 rounded-xl border border-slate-200 p-3 text-sm font-bold text-slate-700"><span>{{ $label }}</span><input wire:model="{{ $model }}" type="checkbox" class="rounded border-slate-300 text-cyan-700"></label>@endforeach @unless(auth()->user()->hasRole('student'))<label class="flex items-center justify-between gap-4 rounded-xl border border-slate-200 p-3 text-sm font-bold text-slate-700"><span><span class="block">Allow authorised private conversations</span><span class="block text-[10px] font-normal text-slate-500">School policy and verified relationships still apply.</span></span><input wire:model="allowPrivateMessages" type="checkbox" class="rounded border-slate-300 text-cyan-700"></label>@endunless</div><button class="mt-5 w-full rounded-xl bg-cyan-700 px-4 py-3 text-sm font-black text-white">Save preferences</button></form></div>
    @endif
</div>
