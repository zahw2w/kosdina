<template x-if="activeGroupId === 'messages' && activeItem === 'گفتگوها'">
  <div class="grid gap-4 lg:grid-cols-[320px_1fr]">
    <div class="bg-white border border-gray-100 rounded-2xl p-4 space-y-4">
      <div class="flex items-center justify-between">
        <div>
          <p class="text-sm font-semibold text-ink-900">گفتگوها</p>
          <p class="text-xs text-ink-400">همه گفتگوهای شما</p>
        </div>
        <button @click="fetchChatRooms()" class="text-[12px] text-teal-700 hover:text-teal-900">به‌روزرسانی</button>
      </div>

      <div x-show="loadingChatRooms" class="space-y-3">
        <template x-for="i in 5" :key="i"><div class="h-14 rounded-2xl skeleton"></div></template>
      </div>

      <div x-show="!loadingChatRooms && chatRooms.length === 0" class="rounded-2xl border border-dashed border-gray-200 p-6 text-center text-ink-500">
        هیچ گفتگویی پیدا نشد
      </div>

      <div x-show="!loadingChatRooms" class="space-y-3">
        <template x-for="room in chatRooms" :key="room.id">
          <button @click="selectChatRoom(room)" class="w-full text-right p-3 rounded-2xl border transition-colors hover:border-teal-200" :class="selectedChatRoom?.id === room.id ? 'border-teal-500 bg-teal-50' : 'border-gray-100 bg-white'">
            <p class="font-semibold text-ink-900 truncate" x-text="chatRoomTitle(room)"></p>
            <p class="text-xs text-ink-400 truncate" x-text="room.messages?.[0]?.message ?? 'بدون پیام'"></p>
            <p class="text-[11px] text-ink-300 mt-1" x-text="formatRoomDate(room.updated_at)"></p>
          </button>
        </template>
      </div>
    </div>

    <div class="bg-white border border-gray-100 rounded-2xl p-4 flex flex-col h-full">
      <div class="flex items-center justify-between mb-4">
        <div>
          <p class="text-sm font-semibold text-ink-900" x-text="selectedChatRoom ? chatRoomTitle(selectedChatRoom) : 'یک گفتگو انتخاب کنید'"></p>
          <p class="text-xs text-ink-400" x-text="selectedChatRoom ? 'پیام‌های این گفتگو' : 'برای مشاهده پیام‌ها یک گفتگوی سمت چپ را انتخاب کنید'"></p>
        </div>
        <div class="flex items-center gap-2">
          <button x-show="selectedChatRoom" @click="archiveSelectedRoom()" class="text-[12px] text-rose-600 hover:text-rose-800">بایگانی</button>
          <button x-show="selectedChatRoom" @click="markSelectedRoomRead()" class="text-[12px] text-sky-600 hover:text-sky-800">علامت خوانده‌شده</button>
        </div>
      </div>

      <div x-show="!selectedChatRoom" class="flex-1 rounded-2xl border border-gray-100 border-dashed p-8 text-center text-ink-500">
        گفتگو انتخاب نشده
      </div>

      <div x-show="selectedChatRoom" class="flex-1 flex flex-col">
        <div class="space-y-3 overflow-y-auto mb-4 pr-1" style="max-height:420px;" x-show="!loadingMessages">
          <template x-for="message in messages" :key="message.id">
            <div class="rounded-2xl p-3 max-w-[calc(100%-80px)]" :class="message.sender_id === currentUserId ? 'bg-teal-50 self-end text-right ml-auto' : 'bg-gray-50 self-start text-right mr-auto'">
              <p class="text-sm text-ink-900" x-text="message.message ?? 'پیام بدون متن'"></p>
              <template x-if="message.attachments && message.attachments.length">
                <div class="mt-3 space-y-2">
                  <template x-for="attachment in message.attachments" :key="attachment.id">
                    <a :href="attachment.file_url" target="_blank" class="block text-xs text-sky-600 underline" x-text="attachment.file_url ? attachment.file_path.split('/').pop() : 'مشاهده فایل'"></a>
                  </template>
                </div>
              </template>
              <p class="text-[11px] text-ink-400 mt-2" x-text="formatRoomDate(message.created_at)"></p>
            </div>
          </template>
        </div>
        <div x-show="loadingMessages" class="flex-1 space-y-3">
          <template x-for="i in 4" :key="i"><div class="h-14 rounded-2xl skeleton"></div></template>
        </div>
        <div class="mt-auto">
          <textarea x-model="messageDraft" rows="3" class="w-full rounded-2xl border border-gray-200 p-3 text-right text-ink-900" placeholder="پیام خود را بنویسید..."></textarea>
          <div class="mt-3 flex flex-col gap-2">
            <label class="block text-[12px] text-ink-500">ضمیمه فایل</label>
            <input type="file" @change="handleAttachmentChange($event)" class="w-full text-sm text-ink-700" />
            <p x-show="attachmentFile" class="text-[12px] text-ink-500">فایل انتخاب‌شده: <span x-text="attachmentFile.name"></span></p>
          </div>
          <div class="flex items-center justify-between gap-2 mt-3">
            <button @click="sendChatMessage()" class="inline-flex items-center justify-center rounded-2xl bg-teal-600 text-white px-4 py-2 text-[13px] font-semibold hover:bg-teal-700">ارسال پیام</button>
            <span class="text-[11px] text-ink-400" x-show="selectedChatRoom" x-text="messages.length + ' پیام'"></span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<template x-if="activeGroupId === 'messages' && activeItem === 'آرشیو پیام‌ها'">
  <div class="bg-white border border-gray-100 rounded-2xl p-4">
    <div class="flex items-center justify-between mb-4">
      <div>
        <p class="text-sm font-semibold text-ink-900">آرشیو گفتگوها</p>
        <p class="text-xs text-ink-400">گفتگوهای بایگانی شده</p>
      </div>
      <button @click="fetchArchivedRooms()" class="text-[12px] text-teal-700 hover:text-teal-900">بارگذاری مجدد</button>
    </div>

    <div x-show="loadingChatRooms" class="space-y-3">
      <template x-for="i in 5" :key="i"><div class="h-14 rounded-2xl skeleton"></div></template>
    </div>

    <div x-show="!loadingChatRooms && archivedRooms.length === 0" class="rounded-2xl border border-dashed border-gray-200 p-6 text-center text-ink-500">
      هیچ گفتگویی در آرشیو وجود ندارد
    </div>

    <div x-show="!loadingChatRooms" class="space-y-3">
      <template x-for="room in archivedRooms" :key="room.id">
        <button @click="selectChatRoom(room)" class="w-full text-right p-3 rounded-2xl border transition-colors hover:border-teal-200" :class="selectedChatRoom?.id === room.id ? 'border-teal-500 bg-teal-50' : 'border-gray-100 bg-white'">
          <p class="font-semibold text-ink-900 truncate" x-text="chatRoomTitle(room)"></p>
          <p class="text-xs text-ink-400 truncate" x-text="room.messages?.[0]?.message ?? 'بدون پیام'"></p>
          <p class="text-[11px] text-ink-300 mt-1" x-text="formatRoomDate(room.updated_at)"></p>
        </button>
      </template>
    </div>
  </div>
</template>

<template x-if="activeGroupId === 'messages' && activeItem === 'فایل‌های ارسالی'">
  <div class="bg-white border border-gray-100 rounded-2xl p-10 text-center">
    <p class="font-bold text-[15px] text-ink-900">فایل‌های ارسالی</p>
    <p class="text-[13px] text-ink-400 mt-2">این بخش به‌زودی با پشتیبانی از ضمیمه پیام فعال خواهد شد.</p>
  </div>
</template>

<template x-if="activeGroupId !== 'messages'">
  <div class="animate-fadeUp">
    <div class="bg-white border border-dashed border-gray-200 rounded-2xl p-10 text-center">
      <div class="w-14 h-14 rounded-2xl bg-teal-50 text-teal-600 flex items-center justify-center mx-auto mb-4 text-[22px]" x-text="activeGroupIcon"></div>
      <p class="font-extrabold text-[16px] text-ink-900" x-text="activeItem"></p>
      <p class="text-[13px] text-ink-400 mt-2 max-w-sm mx-auto">
        این بخش آماده اتصال به API واقعی است. محتوای «<span x-text="activeItem"></span>» از زیرمجموعه «<span x-text="activeGroupLabel"></span>» اینجا نمایش داده می‌شود.
      </p>
    </div>
  </div>
</template>
