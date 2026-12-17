<template>
    <div v-if="editor">
        <FLabel
            v-if="label"
            :name="name"
        >
            {{ label }}
        </FLabel>

        <div
            class="border border-b-0 border-gray-200 rounded-t-xl"
        >
            <div
                v-auto-animate
                class="f-menu-bar **:text-gray-600 overflow-hidden"
            >
                <TooltipProvider
                    :delay-duration="500"
                >
                    <div
                        class="flex flex-wrap items-center p-2 gap-1"
                    >
                        <!-- <SimpleTooltip tooltip="Fetstil"> -->
                        <button
                            :class="{ 'is-active': editor.isActive('bold') }"
                            class="menubar__button"
                            @click="editor.chain().focus().toggleBold().run()"
                        >
                            <BoldIcon />
                        </button>
                        <!-- </SimpleTooltip> -->

                        <SimpleTooltip tooltip="Kursiv">
                            <button
                                :class="{ 'is-active': editor.isActive('italic') }"
                                class="menubar__button"
                                @click="editor.chain().focus().toggleItalic().run()"
                            >
                                <ItalicIcon />
                            </button>
                        </SimpleTooltip>

                        <SimpleTooltip tooltip="Genomstruken">
                            <button
                                :class="{ 'is-active': editor.isActive('strike') }"
                                class="menubar__button"
                                @click="editor.chain().focus().toggleStrike().run()"
                            >
                                <StrikethroughIcon />
                            </button>
                        </SimpleTooltip>

                        <SimpleTooltip tooltip="Understruken">
                            <button
                                :class="{ 'is-active': editor.isActive('underline') }"
                                class="menubar__button"
                                @click="editor.chain().focus().toggleUnderline().run()"
                            >
                                <UnderlineIcon />
                            </button>
                        </SimpleTooltip>

                        <Dropdown
                            ref="linkdropdown"
                            strategy="fixed"
                            placement="bottom"
                            :auto-hide="() => !pickerOpen"
                            :hide-triggers="(triggers) => pickerOpen ? [] : triggers"
                            @click="getLinkUrl(editor.getAttributes('link'))"
                        >
                            <SimpleTooltip tooltip="Infoga länk">
                                <button
                                    :class="{ 'is-active': editor.isActive('link') }"
                                    class="menubar__button"
                                    type="button"
                                >
                                    <LinkInterlockedIcon />
                                </button>
                            </SimpleTooltip>

                            <template #popper="{ hide }">
                                <div class="w-72 flex flex-col gap-0.5 bg-white px-4 rounded-lg border border-gray-200 shadow-lg ">
                                    <FTabs
                                        :identifier="tabIdentifier"
                                        class="[&_li]:flex-1"
                                        @change="setLinkType"
                                    >
                                        <FTab
                                            title="URL"
                                            class="py-4"
                                            value-key="link"
                                        >
                                            <FInput
                                                v-model="linkUrl"
                                                class="w-64 mb-4 "
                                                label="Ange länk"
                                                name="link"
                                                placeholder="https://"
                                                type="url"
                                                @keyup.enter="updateLink()"
                                            />
                                        </FTab>
                                        <FTab
                                            title="Fil"
                                            value-key="file"
                                            class="py-4"
                                        >
                                            <button
                                                type="button"
                                                class="w-64 px-4 py-2 text-white fabriq-btn btn-royal"
                                                @click="addFile"
                                            >
                                                <span class="text-white">Välj fil</span>
                                            </button>
                                            <small
                                                v-if="linkType === 'file' && attachedFileName"
                                                class="block mt-1 truncate"
                                            >Länkad fil: {{ attachedFileName }}</small>
                                        </FTab>
                                    </FTabs>
                                    <FSwitch
                                        v-model="linkOpenNewTab"
                                        class="flex justify-between mb-4"
                                    >
                                        <FLabel>
                                            Öppnas i ny flik?
                                        </FLabel>
                                    </FSwitch>
                                    <div class="flex justify-between mb-2">
                                        <button
                                            class="fabriq-btn btn-ghost"
                                            @click="updateLink(true)"
                                        >
                                            <TrashIcon />
                                        </button>
                                        <div class="flex gap-2">
                                            <button
                                                type="button"
                                                class="px-4 py-2.5 fabriq-btn btn-ghost"
                                                @click="hide"
                                            >
                                                Stäng
                                            </button>
                                            <button
                                                class="px-4 py-2 text-white fabriq-btn btn-royal"
                                                @click="updateLink()"
                                            >
                                                <span class="text-white">
                                                    Infoga
                                                </span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </Dropdown>

                        <SimpleTooltip tooltip="Ta bort formatering">
                            <button
                                :class="{ 'is-active': editor.isActive('underline') }"
                                class="menubar__button"
                                @click="editor.chain().focus().unsetAllMarks().clearNodes().run()"
                            >
                                <RemoveFormattingIcon />
                            </button>
                        </SimpleTooltip>

                        <!-- <div class="h-6 bg-gray-300 w-px mx-1" /> -->
                        <Dropdown
                            ref="headingDropdown"
                            strategy="fixed"
                            placement="bottom-start"
                            :skidding="0"
                        >
                            <div class="group flex items-center rounded-md rounded-md">
                                <button
                                    type="button"
                                    class="menubar__button text-sm! w-18! rounded-r-none! text-left! group-hover:bg-royal-50 hover:bg-royal-100/60!"
                                    :class="editor.isActive('heading') && 'is-active'"
                                    :aria-label="currentHeadingLevel ? 'Stäng av rubrik' : 'Välj rubrik'"
                                    @click.stop="toggleCurrentHeading"
                                >
                                    {{ headingLabel }}
                                </button>
                                <button
                                    type="button"
                                    class="menubar__button w-5! rounded-l-none! group-hover:bg-royal-50 hover:bg-royal-100/60!"
                                    aria-label="Välj rubriknivå"
                                >
                                    <ChevronDown class="size-4 text-gray-500 group-hover:text-gray-600 transition-colors" />
                                </button>
                            </div>

                            <template #popper="{hide}">
                                <div class="flex flex-col gap-0.5 bg-white p-1 rounded-lg w-48 border border-gray-200 shadow-lg">
                                    <button
                                        type="button"
                                        :class="['w-full flex items-center justify-between text-left px-3 py-2 rounded-md hover:bg-royal-50', editor.isActive('heading', { level: 1 }) && 'bg-royal-50']"
                                        @click="setHeadingLevel(1);hide()"
                                    >
                                        <span class="text-xs text-gray-500">Rubrik 1</span>
                                        <span class="text-2xl font-bold leading-none text-gray-900">Aa</span>
                                    </button>

                                    <button
                                        type="button"
                                        :class="['w-full flex items-center justify-between text-left px-3 py-2 rounded-md hover:bg-royal-50', editor.isActive('heading', { level: 2 }) && 'bg-royal-50']"
                                        @click="setHeadingLevel(2);hide()"
                                    >
                                        <span class="text-xs text-gray-500">Rubrik 2</span>
                                        <span class="text-xl font-semibold leading-none text-gray-900">Aa</span>
                                    </button>

                                    <button
                                        type="button"
                                        :class="['w-full flex items-center justify-between text-left px-3 py-2 rounded-md hover:bg-royal-50', editor.isActive('heading', { level: 3 }) && 'bg-royal-50']"
                                        @click="setHeadingLevel(3);hide()"
                                    >
                                        <span class="text-xs text-gray-500">Rubrik 3</span>
                                        <span class="text-lg font-semibold leading-none text-gray-900">Aa</span>
                                    </button>
                                    <button
                                        type="button"
                                        :class="['w-full flex items-center justify-between text-left px-3 py-2 rounded-md hover:bg-royal-50', editor.isActive('heading', { level: 4 }) && 'bg-royal-50']"
                                        @click="setHeadingLevel(4);hide()"
                                    >
                                        <span class="text-xs text-gray-500">Rubrik 4</span>
                                        <span class="text-base font-semibold leading-none text-gray-900">Aa</span>
                                    </button>
                                </div>
                            </template>
                        </Dropdown>

                        <!-- <div class="h-6 bg-gray-300 w-px mx-1" /> -->
                        <Dropdown
                            strategy="fixed"
                            placement="bottom-start"
                            :skidding="0"
                        >
                            <div class="group flex items-center rounded-md">
                                <SimpleTooltip :tooltip="alignmentLabel">
                                    <button
                                        type="button"
                                        class="menubar__button rounded-r-none! group-hover:bg-royal-50 hover:bg-royal-100/60!"
                                        :class="editor.isActive({ textAlign: currentTextAlignment }) && 'is-active'"
                                        aria-label="Använd aktuell textjustering"
                                        @click.stop="editor.chain().focus().toggleTextAlign(currentTextAlignment).run()"
                                    >
                                        <component
                                            :is="alignmentIcon"
                                            class="size-4"
                                        />
                                    </button>
                                </SimpleTooltip>

                                <button
                                    type="button"
                                    class="menubar__button w-5! rounded-l-none! group-hover:bg-royal-50 hover:bg-royal-100/60!"
                                    aria-label="Välj textjustering"
                                >
                                    <ChevronDown class="size-4 text-gray-500 group-hover:text-gray-600 transition-colors" />
                                </button>
                            </div>
                            <template #popper="{ hide }">
                                <div class="flex flex-col gap-0.5 bg-white p-1 rounded-lg w-48 border border-gray-200 shadow-lg">
                                    <button
                                        type="button"
                                        class="w-full flex items-center gap-2 px-3 py-2 rounded-md text-left text-sm text-gray-700 hover:bg-royal-50"
                                        :class="currentTextAlignment === 'left' && 'bg-royal-50'"
                                        @click="editor.chain().focus().toggleTextAlign('left').run(); hide()"
                                    >
                                        <AlignLeftIcon /> Vänsterställ
                                    </button>
                                    <button
                                        type="button"
                                        class="w-full flex items-center gap-2 px-3 py-2 rounded-md text-left text-sm text-gray-700 hover:bg-royal-50"
                                        :class="currentTextAlignment === 'center' && 'bg-royal-50'"
                                        @click="editor.chain().focus().toggleTextAlign('center').run(); hide()"
                                    >
                                        <AlignCenterIcon /> Centrera
                                    </button>
                                    <button
                                        type="button"
                                        class="w-full flex items-center gap-2 px-3 py-2 rounded-md text-left text-sm text-gray-700 hover:bg-royal-50"
                                        :class="currentTextAlignment === 'right' && 'bg-royal-50'"
                                        @click="editor.chain().focus().toggleTextAlign('right').run(); hide()"
                                    >
                                        <AlignRightIcon /> Högerställ
                                    </button>
                                    <button
                                        type="button"
                                        class="w-full flex items-center gap-2 px-3 py-2 rounded-md text-left text-sm text-gray-700 hover:bg-royal-50"
                                        :class="currentTextAlignment === 'justify' && 'bg-royal-50'"
                                        @click="editor.chain().focus().toggleTextAlign('justify').run(); hide()"
                                    >
                                        <AlignJustifyIcon /> Justera
                                    </button>
                                </div>
                            </template>
                        </Dropdown>

                        <Dropdown
                            strategy="fixed"
                            placement="bottom-start"
                            :skidding="0"
                        >
                            <div class="group flex items-center rounded-md">
                                <SimpleTooltip :tooltip="listLabel">
                                    <button
                                        type="button"
                                        class="menubar__button rounded-r-none! group-hover:bg-royal-50 hover:bg-royal-100/60!"
                                        :class="(editor.isActive('bulletList') || editor.isActive('orderedList')) && 'is-active'"
                                        aria-label="Växla aktuell listtyp"
                                        @click.stop="toggleCurrentList"
                                    >
                                        <component
                                            :is="listIcon"
                                            class="size-4"
                                        />
                                    </button>
                                </SimpleTooltip>

                                <button
                                    type="button"
                                    class="menubar__button w-5! rounded-l-none! group-hover:bg-royal-50 hover:bg-royal-100/60!"
                                    aria-label="Välj listtyp"
                                >
                                    <ChevronDown class="size-4 text-gray-500 group-hover:text-gray-600 transition-colors" />
                                </button>
                            </div>
                            <template #popper="{ hide }">
                                <div class="flex flex-col gap-0.5 bg-white p-1 rounded-lg w-48 border border-gray-200 shadow-lg">
                                    <button
                                        type="button"
                                        class="w-full flex items-center gap-2 px-3 py-2 rounded-md text-left text-sm text-gray-700 hover:bg-royal-50"
                                        :class="editor.isActive('bulletList') && 'bg-royal-50'"
                                        @click="editor.chain().focus().toggleBulletList().run(); hide()"
                                    >
                                        <ListIcon /> Punktlista
                                    </button>
                                    <button
                                        type="button"
                                        class="w-full flex items-center gap-2 px-3 py-2 rounded-md text-left text-sm text-gray-700 hover:bg-royal-50"
                                        :class="editor.isActive('orderedList') && 'bg-royal-50'"
                                        @click="editor.chain().focus().toggleOrderedList().run(); hide()"
                                    >
                                        <ListOrderedIcon /> Numrerad lista
                                    </button>
                                </div>
                            </template>
                        </Dropdown>

                        <!-- <div class="h-6 bg-gray-300 w-px mx-1" /> -->
                        <SimpleTooltip tooltip="Infoga bild">
                            <button
                                class="menubar__button"
                                @click="addImage"
                            >
                                <ImageIcon />
                            </button>
                        </SimpleTooltip>

                        <Dropdown
                            ref="iframedropdown"
                            strategy="fixed"
                            placement="bottom"
                            :skidding="0"
                        >
                            <SimpleTooltip tooltip="Infoga iframe">
                                <button
                                    :class="{ 'is-active': editor.isActive('iframe') }"
                                    class="menubar__button"
                                    type="button"
                                >
                                    <PresentationIcon />
                                </button>
                            </SimpleTooltip>

                            <template #popper="{ hide }">
                                <div class="w-72 flex flex-col gap-0.5 bg-white p-4 rounded-lg border border-gray-200 shadow-lg ">
                                    <FInput
                                        v-model="embedCode"
                                        input-type="textarea"
                                        class="w-64 font-mono text-xs"
                                        label="Embed-kod"
                                        :rows="3"
                                        name="embed"
                                        placeholder="Klistra in embed-koden här"
                                    />

                                    <div class="flex justify-end gap-2 mt-2">
                                        <button
                                            type="button"
                                            class="px-4 py-2.5 fabriq-btn btn-ghost"
                                            @click="hide"
                                        >
                                            Stäng
                                        </button>
                                        <button
                                            class="px-4 py-2 text-white fabriq-btn btn-royal"
                                            @click="updateLink()"
                                        >
                                            <span class="text-white">
                                                Infoga
                                            </span>
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </Dropdown>

                        <SimpleTooltip tooltip="Skapa tabell">
                            <button
                                class="menubar__button"
                                :class="{ 'is-active': editor.isActive('table') }"
                                @click="editor.chain().focus().insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run()"
                            >
                                <TableIcon />
                            </button>
                        </SimpleTooltip>

                        <div class="h-5 border-l ml-auto mr-2" />

                        <SimpleTooltip tooltip="Ångra">
                            <button
                                class="menubar__button"
                                :disabled="!editor.can().undo()"
                                @click="editor.chain().focus().undo().run()"
                            >
                                <Undo2Icon />
                            </button>
                        </SimpleTooltip>


                        <SimpleTooltip tooltip="Upprepa">
                            <button
                                class="menubar__button"
                                :disabled="!editor.can().redo()"
                                @click="editor.chain().focus().redo().run()"
                            >
                                <Redo2Icon />
                            </button>
                        </SimpleTooltip>
                    </div>
                </TooltipProvider>


                <TooltipProvider
                    :delay-duration="0"
                >
                    <BubbleMenu
                        :editor="editor"
                        :should-show="shouldShowTableMenu"
                        :get-referenced-virtual-element="getTableVirtualElement"
                        :options="{ strategy: 'fixed', placement: 'top-start', offset: 8 }"
                        class="f-menu-bar z-50 rounded-lg border-gray-200 bg-white p-2 shadow-lg"
                    >
                        <div
                            class="flex flex-wrap items-center gap-2 table-controls [&_svg]:size-5"
                            @mousedown.prevent
                        >
                            <SimpleTooltip tooltip="Ta bort tabell">
                                <button
                                    class="menubar__button"
                                    @click="editor.chain().focus().deleteTable().run()"
                                >
                                    <svg
                                        viewBox="0 0 24 24"
                                        class="size-4"
                                        fill="none"
                                        xmlns="http://www.w3.org/2000/svg"
                                    >
                                        <path
                                            fill-rule="evenodd"
                                            clip-rule="evenodd"
                                            d="M24 19.5C24 21.9853 21.9853 24 19.5 24C17.0147 24 15 21.9853 15 19.5C15 17.0147 17.0147 15 19.5 15C21.9853 15 24 17.0147 24 19.5ZM17 19.25C17 19.125 17.0911 19 17.2083 19H21.7917C21.8958 19 22 19.125 22 19.25V19.75C22 19.8906 21.8958 20 21.7917 20H17.2083C17.0911 20 17 19.8906 17 19.75V19.25Z"
                                            fill="#1F2937"
                                        />
                                        <path
                                            fill-rule="evenodd"
                                            clip-rule="evenodd"
                                            d="M20.9375 2H3.0625C1.90234 2 1 2.98214 1 4.14286V19.8571C1 21.0625 1.90234 22 3.0625 22H13.4982C13.3094 21.5474 13.1704 21.069 13.0879 20.5714H9.25V16.2857H13.8491C14.3966 15.3252 15.182 14.5178 16.125 13.9438V10.5714H21.625V13.3553C22.1122 13.5238 22.5731 13.7485 23 14.0218V4.14286C23 2.98214 22.0547 2 20.9375 2ZM3.0625 20.5714H7.875V16.2857H2.375V19.8571C2.375 20.2589 2.67578 20.5714 3.0625 20.5714ZM2.375 14.8571H7.875V10.5714H2.375V14.8571ZM2.375 9.14286H7.875V4.85714H2.375V9.14286ZM9.25 14.8571H14.75V10.5714H9.25V14.8571ZM9.25 9.14286H14.75V4.85714H9.25V9.14286ZM16.125 9.14286H21.625V4.85714H16.125V9.14286Z"
                                            fill="#1F2937"
                                        />
                                    </svg>
                                </button>
                            </SimpleTooltip>

                            <SimpleTooltip tooltip="Lägg till kolumn till vänster">
                                <button
                                    class="menubar__button"
                                    @click="editor.chain().focus().addColumnBefore().run()"
                                >
                                    <svg
                                        width="24"
                                        height="24"
                                        class="size-4"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        xmlns="http://www.w3.org/2000/svg"
                                    >
                                        <path
                                            d="M20 2.00003L16 2C14.875 2 14 2.98214 14 4.14286V19.8571C14 21.0625 14.875 22 16 22L20 22C21.0833 22 22 21.0625 22 19.8572V4.14289C22 2.98218 21.0833 2.00003 20 2.00003ZM20.6667 16.2857V19.8572C20.6667 20.259 20.3333 20.5715 20 20.5715H15.3333V16.2857H20.6667ZM20.6667 14.8572H15.3333V10.5715H20.6667V14.8572ZM20.6667 9.14289H15.3333V4.85718H20.6667V9.14289Z"
                                            fill="#1F2937"
                                        />
                                        <path
                                            fill-rule="evenodd"
                                            clip-rule="evenodd"
                                            d="M6.5 17C8.98528 17 11 14.9853 11 12.5C11 10.0147 8.98528 8 6.5 8C4.01472 8 2 10.0147 2 12.5C2 14.9853 4.01472 17 6.5 17ZM6.91667 12.0833H8.79167C8.89583 12.0833 9 12.1875 9 12.2917V12.7083C9 12.8255 8.89583 12.9167 8.79167 12.9167H6.91667V14.7917C6.91667 14.9089 6.8125 15 6.70833 15H6.29167C6.17448 15 6.08333 14.9089 6.08333 14.7917V12.9167H4.20833C4.09115 12.9167 4 12.8255 4 12.7083V12.2917C4 12.1875 4.09115 12.0833 4.20833 12.0833H6.08333V10.2083C6.08333 10.1042 6.17448 10 6.29167 10H6.70833C6.8125 10 6.91667 10.1042 6.91667 10.2083V12.0833Z"
                                            fill="#1F2937"
                                        />
                                    </svg>
                                </button>
                            </SimpleTooltip>

                            <SimpleTooltip tooltip="Lägg till kolumn till höger">
                                <button
                                    class="menubar__button"
                                    @click="editor.chain().focus().addColumnAfter().run()"
                                >
                                    <svg
                                        width="24"
                                        height="24"
                                        class="size-4"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        xmlns="http://www.w3.org/2000/svg"
                                    >
                                        <path
                                            d="M8 2.00003L4 2C2.875 2 2 2.98214 2 4.14286V19.8571C2 21.0625 2.875 22 4 22L8 22C9.08333 22 10 21.0625 10 19.8572V4.14289C10 2.98218 9.08333 2.00003 8 2.00003ZM8.66667 16.2857V19.8572C8.66667 20.259 8.33333 20.5715 8 20.5715H3.33333V16.2857H8.66667ZM8.66667 14.8572H3.33333V10.5715H8.66667V14.8572ZM8.66667 9.14289H3.33333V4.85718H8.66667V9.14289Z"
                                            fill="#1F2937"
                                        />
                                        <path
                                            fill-rule="evenodd"
                                            clip-rule="evenodd"
                                            d="M22 12.5C22 14.9853 19.9853 17 17.5 17C15.0147 17 13 14.9853 13 12.5C13 10.0147 15.0147 8 17.5 8C19.9853 8 22 10.0147 22 12.5ZM17.9167 12.0833H19.7917C19.8958 12.0833 20 12.1875 20 12.2917V12.7083C20 12.8255 19.8958 12.9167 19.7917 12.9167H17.9167V14.7917C17.9167 14.9089 17.8125 15 17.7083 15H17.2917C17.1745 15 17.0833 14.9089 17.0833 14.7917V12.9167H15.2083C15.0911 12.9167 15 12.8255 15 12.7083V12.2917C15 12.1875 15.0911 12.0833 15.2083 12.0833H17.0833V10.2083C17.0833 10.1042 17.1745 10 17.2917 10H17.7083C17.8125 10 17.9167 10.1042 17.9167 10.2083V12.0833Z"
                                            fill="#1F2937"
                                        />
                                    </svg>
                                </button>
                            </SimpleTooltip>

                            <SimpleTooltip tooltip="Ta bort kolumn">
                                <button
                                    class="menubar__button"
                                    @click="editor.chain().focus().deleteColumn().run()"
                                >
                                    <svg
                                        width="24"
                                        height="24"
                                        class="size-4"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        xmlns="http://www.w3.org/2000/svg"
                                    >
                                        <path
                                            fill-rule="evenodd"
                                            clip-rule="evenodd"
                                            d="M15.5 17C17.9853 17 20 14.9853 20 12.5C20 10.0147 17.9853 8 15.5 8C14.0864 8 12.825 8.65183 12 9.67133C11.3746 10.4442 11 11.4284 11 12.5C11 13.5716 11.3746 14.5558 12 15.3287C12.825 16.3482 14.0864 17 15.5 17ZM13 12.25C13 12.125 13.0911 12 13.2083 12H17.7917C17.8958 12 18 12.125 18 12.25V12.75C18 12.8906 17.8958 13 17.7917 13H13.2083C13.0911 13 13 12.8906 13 12.75V12.25Z"
                                            fill="#1F2937"
                                        />
                                        <path
                                            d="M10 2.00003L6 2C4.875 2 4 2.98214 4 4.14286V19.8571C4 21.0625 4.875 22 6 22L10 22C11.0833 22 12 21.0625 12 19.8572V17.9782C11.5059 17.6619 11.0574 17.2805 10.6667 16.8462V19.8572C10.6667 20.259 10.3333 20.5715 10 20.5715H5.33333V16.2857H10.2156C10.0556 16.0627 9.90926 15.8291 9.77798 15.5862C9.65112 15.3515 9.53829 15.1081 9.44059 14.8572H5.33333V10.5715H9.29087C9.44766 10.0661 9.66446 9.58713 9.93292 9.14289H5.33333V4.85718H10.6667V8.15378C11.0574 7.71949 11.5059 7.33815 12 7.02182V4.14289C12 2.98218 11.0833 2.00003 10 2.00003Z"
                                            fill="#1F2937"
                                        />
                                    </svg>
                                </button>
                            </SimpleTooltip>

                            <SimpleTooltip tooltip="Lägg till rad innan">
                                <button
                                    class="menubar__button"
                                    @click="editor.chain().focus().addRowBefore().run()"
                                >
                                    <svg
                                        width="24"
                                        height="24"
                                        viewBox="0 0 24 24"
                                        class="size-4"
                                        fill="none"
                                        xmlns="http://www.w3.org/2000/svg"
                                    >
                                        <path
                                            fill-rule="evenodd"
                                            clip-rule="evenodd"
                                            d="M20.125 14H3.875C2.82031 14 2 15.1 2 16.4V19.6C2 20.95 2.82031 22 3.875 22H20.125C21.1406 22 22 20.95 22 19.6V16.4C22 15.1 21.1406 14 20.125 14ZM14.5 20.4H9.5V15.6H14.5V20.4ZM8.25 20.4H3.875C3.52344 20.4 3.25 20.05 3.25 19.6V16.3474C3.25 15.9143 3.53409 15.5993 3.89935 15.5993L8.25 15.6V20.4ZM20.75 19.6V16.4C20.75 15.95 20.4766 15.6 20.125 15.6H15.75V20.4H20.125C20.4375 20.4 20.75 20.05 20.75 19.6Z"
                                            fill="#1F2937"
                                        />
                                        <path
                                            fill-rule="evenodd"
                                            clip-rule="evenodd"
                                            d="M12.5 11C14.9853 11 17 8.98528 17 6.5C17 4.01472 14.9853 2 12.5 2C10.0147 2 8 4.01472 8 6.5C8 8.98528 10.0147 11 12.5 11ZM12.9167 6.08333H14.7917C14.8958 6.08333 15 6.1875 15 6.29167V6.70833C15 6.82552 14.8958 6.91667 14.7917 6.91667H12.9167V8.79167C12.9167 8.90885 12.8125 9 12.7083 9H12.2917C12.1745 9 12.0833 8.90885 12.0833 8.79167V6.91667H10.2083C10.0911 6.91667 10 6.82552 10 6.70833V6.29167C10 6.1875 10.0911 6.08333 10.2083 6.08333H12.0833V4.20833C12.0833 4.10417 12.1745 4 12.2917 4H12.7083C12.8125 4 12.9167 4.10417 12.9167 4.20833V6.08333Z"
                                            fill="#1F2937"
                                        />
                                    </svg>
                                </button>
                            </SimpleTooltip>

                            <SimpleTooltip tooltip="Tabellrubrik">
                                <button
                                    class="menubar__button"
                                    @click="editor.chain().focus().toggleHeaderRow().run()"
                                >
                                    <TableHeadIcon class="size-4" />
                                </button>
                            </SimpleTooltip>

                            <SimpleTooltip tooltip="Lägg till rad under">
                                <button
                                    class="menubar__button"
                                    @click="editor.chain().focus().addRowAfter().run()"
                                >
                                    <svg
                                        width="24"
                                        height="24"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        class="size-4"
                                        xmlns="http://www.w3.org/2000/svg"
                                    >
                                        <path
                                            fill-rule="evenodd"
                                            clip-rule="evenodd"
                                            d="M20.125 2H3.875C2.82031 2 2 3.09999 2 4.39998V7.60002C2 8.95001 2.82031 10 3.875 10H20.125C21.1406 10 22 8.95001 22 7.60002V4.39998C22 3.09999 21.1406 2 20.125 2ZM14.5 8.40001H9.5V3.60005H14.5V8.40001ZM8.25 8.40001H3.875C3.52344 8.40001 3.25 8.05002 3.25 7.60002V4.34744C3.25 3.91432 3.53409 3.59932 3.89935 3.59932L8.25 3.60005V8.40001ZM20.75 7.60002V4.40004C20.75 3.95005 20.4766 3.60005 20.125 3.60005H15.75V8.40001H20.125C20.4375 8.40001 20.75 8.05002 20.75 7.60002Z"
                                            fill="currentColor"
                                        />
                                        <path
                                            fill-rule="evenodd"
                                            clip-rule="evenodd"
                                            d="M12.5 22C14.9853 22 17 19.9853 17 17.5C17 15.0147 14.9853 13 12.5 13C10.0147 13 8 15.0147 8 17.5C8 19.9853 10.0147 22 12.5 22ZM12.9167 17.0833H14.7917C14.8958 17.0833 15 17.1875 15 17.2917V17.7083C15 17.8255 14.8958 17.9167 14.7917 17.9167H12.9167V19.7917C12.9167 19.9089 12.8125 20 12.7083 20H12.2917C12.1745 20 12.0833 19.9089 12.0833 19.7917V17.9167H10.2083C10.0911 17.9167 10 17.8255 10 17.7083V17.2917C10 17.1875 10.0911 17.0833 10.2083 17.0833H12.0833V15.2083C12.0833 15.1042 12.1745 15 12.2917 15H12.7083C12.8125 15 12.9167 15.1042 12.9167 15.2083V17.0833Z"
                                            fill="currentColor"
                                        />
                                    </svg>
                                </button>
                            </SimpleTooltip>

                            <SimpleTooltip tooltip="Ta bort rad">
                                <button
                                    class="menubar__button"
                                    @click="editor.chain().focus().deleteRow().run()"
                                >
                                    <svg
                                        width="24"
                                        height="24"
                                        viewBox="0 0 24 24"
                                        class="size-4"
                                        fill="none"
                                        xmlns="http://www.w3.org/2000/svg"
                                    >
                                        <path
                                            fill-rule="evenodd"
                                            clip-rule="evenodd"
                                            d="M16.5 15.5C16.5 17.9853 14.4853 20 12 20C9.51472 20 7.5 17.9853 7.5 15.5C7.5 14.0864 8.15183 12.825 9.17133 12C9.9442 11.3746 10.9284 11 12 11C13.0716 11 14.0558 11.3746 14.8287 12C15.8482 12.825 16.5 14.0864 16.5 15.5ZM9.5 15.25C9.5 15.125 9.59115 15 9.70833 15H14.2917C14.3958 15 14.5 15.125 14.5 15.25V15.75C14.5 15.8906 14.3958 16 14.2917 16H9.70833C9.59115 16 9.5 15.8906 9.5 15.75V15.25Z"
                                            fill="#1F2937"
                                        />
                                        <path
                                            d="M20.125 4H3.875C2.82031 4 2 5.09999 2 6.39998V9.60002C2 10.95 2.82031 12 3.875 12H6.52182C6.91274 11.3894 7.40295 10.8485 7.96967 10.4H3.875C3.52344 10.4 3.25 10.05 3.25 9.60002V6.34744C3.25 5.91432 3.53409 5.59932 3.89935 5.59932L8.25 5.60005V10.1902C8.63748 9.91601 9.05629 9.6832 9.5 9.49816V5.60005H14.5V9.49816C14.9437 9.6832 15.3625 9.91601 15.75 10.1902V5.60005H20.125C20.4766 5.60005 20.75 5.95005 20.75 6.40004V9.60002C20.75 10.05 20.4375 10.4 20.125 10.4H16.0303C16.5971 10.8485 17.0873 11.3894 17.4782 12H20.125C21.1406 12 22 10.95 22 9.60002V6.39998C22 5.09999 21.1406 4 20.125 4Z"
                                            fill="#1F2937"
                                        />
                                    </svg>
                                </button>
                            </SimpleTooltip>

                            <SimpleTooltip tooltip="Slå ihop celler">
                                <button
                                    class="menubar__button"
                                    @click="editor.chain().focus().mergeCells().run()"
                                >
                                    <svg
                                        id="icon--delete_row"
                                        class="size-4 fill-current"
                                        viewBox="0 0 24 24"
                                    >
                                        <path d="M2 19a3 3 0 003 3h14a3 3 0 003-3V5a3 3 0 00-3-3H5a3 3 0 00-3 3v14zm-2 0V5a5 5 0 015-5h14a5 5 0 015 5v14a5 5 0 01-5 5H5a5 5 0 01-5-5zm12-9a1 1 0 011 1v2a1 1 0 01-2 0v-2a1 1 0 011-1zm0 6a1 1 0 011 1v3a1 1 0 01-2 0v-3a1 1 0 011-1zm0-13a1 1 0 011 1v3a1 1 0 01-2 0V4a1 1 0 011-1z" />
                                    </svg>
                                </button>
                            </SimpleTooltip>
                        </div>
                    </BubbleMenu>
                </TooltipProvider>
            </div>
        </div>

        <EditorContent
            :data-disabled="disabled"
            :disabled="disabled"
            :editor="editor"
            :class="[
                'f-editor w-full duration-300 ease-out border border-gray-300 rounded-b focus:outline-none hover:border-gray-400 focus-within:border-gray-800! ring-inset ring-gray-800',
                disabled ? 'pointer-events-none bg-gray-50 cursor-not-allowed' : 'bg-white'
            ]"
        />

        <HelpText v-if="helpText">
            {{ helpText }}
        </HelpText>
    </div>
</template>

<script setup>
import FInput from '@fabriq/components/forms/FInput.vue'
import FLabel from '@fabriq/components/forms/FLabel.vue'
import FSwitch from '@fabriq/components/forms/FSwitch.vue'
import HelpText from '@fabriq/components/forms/HelpText.vue'
import FTab from '@fabriq/components/forms/tabs/FTab.vue'
import FTabs from '@fabriq/components/forms/tabs/FTabs.vue'

import { toast } from '@fabriq/components/toast/toast'
import FileAPI from '@fabriq/models/File.js'
import ImageAPI from '@fabriq/models/Image.js'
import Image from '@tiptap/extension-image'
import Link from '@tiptap/extension-link'
import { TableKit } from '@tiptap/extension-table'
import TextAlign from '@tiptap/extension-text-align'
import Typography from '@tiptap/extension-typography'
import StarterKit from '@tiptap/starter-kit'
import { EditorContent, useEditor } from '@tiptap/vue-3'
import { BubbleMenu } from '@tiptap/vue-3/menus'
import { useEventBus } from '@fabriq/services/eventBus'
import { Dropdown } from 'floating-vue'
import { createModal } from '@fabriq/helpers/utils'
import FMediaPicker from '@fabriq/components/forms/FMediaPicker.vue'
import { computed, ref, useTemplateRef, watch } from 'vue'
import { SimpleTooltip, TooltipProvider } from '@fabriq/components/ui/tooltip/index'
import {
    ChevronDown, BoldIcon, ItalicIcon, StrikethroughIcon, UnderlineIcon, LinkInterlockedIcon,
    RemoveFormattingIcon, Undo2Icon, Redo2Icon, PresentationIcon, ImageIcon, AlignLeftIcon,
    AlignCenterIcon, AlignRightIcon, AlignJustifyIcon, ListOrderedIcon, ListIcon, TableIcon,
} from '@lucide/vue'

defineProps({
    label: {
        type: String,
        default: 'Innehåll',
    },
    sticky: {
        type: Boolean,
        default: false,
    },
    name: {
        type: String,
        default: 'name',
    },
    helpText: {
        type: String,
        default: '',
    },
    disabled: {
        type: Boolean,
        default: false,
    },
})

const eventBus = useEventBus()

const CustomLink = Link.extend({
    addAttributes () {
        return {
            href: { default: '' },
            src: { default: null },
            alt: { default: null },
            title: { default: null },
            target: { default: '_self' },
            'data-filename': { default: '' },
            'data-type': { default: '' },
            download: { default: null },
        }
    },
})

const model = defineModel({
    type: null,
    required: true,
})

model.value ??= ''

const headingDropdownRef = useTemplateRef('headingDropdown')
const linkdropdownRef = useTemplateRef('linkdropdown')
const iframedropdownRef = useTemplateRef('iframedropdown')

const editor = useEditor({
    content: model.value,
    extensions: [
        StarterKit.configure({
            link: false,
        }),
        TableKit.configure({
            table: { resizable: true },
        }),
        CustomLink.configure({
            openOnClick: false,
        }),
        TextAlign.configure({
            types: ['paragraph', 'heading'],
        }),
        Typography.configure(),
        Image.configure({
            resize: {
                enabled: true,
                minWidth: 50,
                minHeight: 50,
                alwaysPreserveAspectRatio: true,
            },
        }),
    ],
    onUpdate: (props) => model.value = props.editor.getHTML(),
})

watch(model, (value) => {
    const isSame = editor.value?.getHTML() === value

    if (!isSame) {
        editor.value?.commands.setContent(value)
    }
})

const linkUrl = ref(null)
const embedCode = ref('')
const linkMenuIsActive = ref(false)
const linkOpenNewTab = ref(false)
const pickerOpen = ref(false)
const attachedFileName = ref('')
const linkType = ref('link')
const tabIdentifier = ref(Math.random().toString(20).substring(2, 6))

const currentHeadingLevel = computed(() => {
    return [1, 2, 3, 4].find(level => editor.value?.isActive('heading', {
        level,
    })) ?? null
})

const currentTextAlignment = computed(() => {
    return ['left', 'center', 'right', 'justify'].find(alignment => editor.value?.isActive({
        textAlign: alignment,
    })) ?? 'left'
})

const alignmentLabel = computed(() => {
    return {
        left: 'Vänsterställ text',
        center: 'Centrera text',
        right: 'Högerställ text',
        justify: 'Justera text',
    }[currentTextAlignment.value]
})

const alignmentIcon = computed(() => {
    return {
        left: AlignLeftIcon,
        center: AlignCenterIcon,
        right: AlignRightIcon,
        justify: AlignJustifyIcon,
    }[currentTextAlignment.value]
})

const headingLabel = computed(() => currentHeadingLevel.value ? `Rubrik ${currentHeadingLevel.value}` : 'Normal')
const listIcon = computed(() => editor.value?.isActive('orderedList') ? ListOrderedIcon : ListIcon)
const listLabel = computed(() => editor.value?.isActive('orderedList') ? 'Numrerad lista' : 'Punktlista')

function shouldShowTableMenu({ editor, view }) {
    return editor.isEditable && view.hasFocus() && editor.isActive('table')
}

const tableMenuGroups = [
    {
        label: 'Rader',
        actions: [
            {
                label: 'Infoga rad ovanför',
                run: () => editor.value?.chain().focus().addRowBefore().run(),
            },
            {
                label: 'Infoga rad nedanför',
                run: () => editor.value?.chain().focus().addRowAfter().run(),
            },
            {
                label: 'Ta bort rad',
                run: () => editor.value?.chain().focus().deleteRow().run(),
            },
        ],
    },
    {
        label: 'Kolumner',
        actions: [
            {
                label: 'Infoga kolumn till vänster',
                run: () => editor.value?.chain().focus().addColumnBefore().run(),
            },
            {
                label: 'Infoga kolumn till höger',
                run: () => editor.value?.chain().focus().addColumnAfter().run(),
            },
            {
                label: 'Ta bort kolumn',
                run: () => editor.value?.chain().focus().deleteColumn().run(),
            },
        ],
    },
    {
        label: 'Celler',
        actions: [
            {
                label: 'Växla rubrikrad',
                run: () => editor.value?.chain().focus().toggleHeaderRow().run(),
            },
            {
                label: 'Slå ihop markerade celler',
                run: () => editor.value?.chain().focus().mergeCells().run(),
            },
        ],
    },
    {
        label: 'Tabell',
        actions: [
            {
                label: 'Ta bort tabell',
                danger: true,
                run: () => editor.value?.chain().focus().deleteTable().run(),
            },
        ],
    },
]

function runTableAction(action, hide) {
    action.run()
    hide()
}

function getTableVirtualElement() {
    const view = editor.value?.view

    if (!view) {
        return null
    }

    const { $from } = view.state.selection

    for (let depth = $from.depth; depth > 0; depth--) {
        if ($from.node(depth).type.name !== 'table') {
            continue
        }

        const tableElement = view.nodeDOM($from.before(depth))

        if (!(tableElement instanceof HTMLElement)) {
            return null
        }

        return {
            getBoundingClientRect: () => tableElement.getBoundingClientRect(),
            contextElement: tableElement,
        }
    }

    return null
}

function toggleCurrentHeading() {
    if (currentHeadingLevel.value) {
        editor.value?.chain().focus().setParagraph().run()

        return
    }

    headingDropdownRef.value.show()
}

function setHeadingLevel(level) {
    if (currentHeadingLevel.value === level) {
        return
    }

    editor.value?.chain().focus().toggleHeading({
        level,
    }).run()
}

function toggleCurrentList() {
    if (editor.value?.isActive('orderedList')) {
        editor.value?.chain().focus().toggleOrderedList().run()

        return
    }

    editor.value?.chain().focus().toggleBulletList().run()
}

function setLinkType (type) {
    linkType.value = type
}

function getLinkUrl (attributes) {
    linkUrl.value = attributes.href

    if(attributes.target === null) {
        attributes.target  = '_self'
    }

    linkOpenNewTab.value = (attributes.target) !== '_self'
    linkType.value = attributes.download ? 'file' : 'link'
    attachedFileName.value = attributes['data-filename']
    linkMenuIsActive.value = true
    eventBus.emit('set-active-tab', {
        identifier: tabIdentifier.value,
        index: linkType.value === 'link' ? 0 : 1,
    })
}

function updateLink (remove = false) {
    if (remove) {
        linkUrl.value = null
        editor.value?.chain().focus().unsetLink().run()
    } else {
        const linkObject = {
            href: linkUrl.value,
            target: linkOpenNewTab.value ? '_blank' : null,
            'data-filename': null,
            'data-type': null,
            download: null,
        }

        editor.value?.chain().focus().setLink(linkObject).run()
    }

    linkdropdownRef.value.close()
}

function showMediaPicker(pickerType = 'image') {
    pickerOpen.value = true
    const modal = createModal(FMediaPicker, {
        mediaType: pickerType,
        onItemPicked: (id) => {
            if(pickerType === 'image') {
                pickImage(id)
            } else {
                pickFile(id)
            }

            modal.close()
        },
        onClosed: () => setTimeout(() => pickerOpen.value = false, 50),
    })
}

function addImage () {
    showMediaPicker('image')
}

function addFile () {
    showMediaPicker('file')
}

async function pickFile (fileId) {
    const { data } = await FileAPI.show(fileId, {})
    const fileObject = {
        href: data.src,
        target: linkOpenNewTab.value ? '_blank' : '_self',
        'data-filename': data.file_name,
        'data-type': data.mime_type,
        download: data.file_name,
    }

    editor.value?.chain().focus().setLink(fileObject).run()
    toast.success({
        title: 'Filen har blivit länkad',
    })
}

async function pickImage (imageId) {
    try {
        const { data } = await ImageAPI.srcSet(imageId, {})

        const imageObject = {
            src: data.src,
            height: data.height,
            width: data.width,
            alt: data.alt_text,
        }

        editor.value?.chain().focus().setImage(imageObject).run()
    } catch (error) {
        console.error(error)
    }
}

function addIframe () {
    if (!embedCode.value.includes('iframe')) {
        iframedropdownRef.value.close()
        toast.warning({
            title: 'Pst!',
            message: 'Det verkar inte vara ett iframe-element som du klistrar in',
        })
        embedCode.value = ''

        return
    }

    const parser = new DOMParser()
    const htmlDocument = parser.parseFromString(embedCode.value, 'text/html')
    const iframeElement = htmlDocument.getElementsByTagName('iframe')[0]
    let classes = ''

    if (iframeElement.getAttribute('src').includes('youtube')) {
        classes = 'aspect-video'
    }

    const data = {
        src: iframeElement.getAttribute('src'),
        width: iframeElement.getAttribute('width'),
        height: iframeElement.getAttribute('height'),
        allow: iframeElement.getAttribute('allow'),
        embedContainerClasses: classes,
        class: '',
    }
    const iframeObject = {
        src: data.src,
        height: data.height,
        width: data.width,
        class: data.class,
        allow: data.allow,
        embedContainerClasses: classes,
    }

    editor.value?.chain().focus().setIframe(iframeObject).run()
    iframedropdownRef.value.close()
    embedCode.value = ''
}

</script>

<style scoped>
.lucide {
    width: 18px;
    height: 18px;
    stroke-width: 1.5;
}
</style>

<style>
@reference '@/../css/app.css';

    img.ProseMirror-selectednode,
    .ProseMirror-selectednode img {
        @apply outline-1 outline-offset-1 outline-royal-400;
    }

    .f-menu-bar {
        button:focus {
            outline: none;
        }

        .is-active {
            background-color: color-mix(in oklab, var(--color-royal-100) 40%, transparent) !important;
            color: var(--color-gray-800) !important;
        }

        .menubar__button {
            @apply inline-flex size-7 shrink-0 items-center justify-center gap-1 p-0 text-sm/tight text-gray-600 transition-colors duration-50 rounded-md hover:bg-royal-50;

            &:disabled {
                @apply cursor-not-allowed opacity-50;

                .lucide {
                    @apply cursor-not-allowed;
                }
            }

            &:focus-visible {
                @apply ring-1;
            }
        }
    }


    .ProseMirror table {
        .selectedCell:after {
            position: absolute;
            z-index: 2;
            inset: 0px;
            content: '';
            pointer-events: none;
            background-color: color-mix(in oklab, var(--color-royal-100) 40%, transparent);
            /* @apply absolute z-2 inset-0 content-[''] pointer-events-none bg-royal-100/40; */
        }

        .column-resize-handle {
            position: absolute;
            inset-block: 0px;
            right: -2px;
            width: 4px;z-index: 20;
            background-color: var(--color-gold-300);
            /* pointer-events: none; */
            cursor: col-resize !important;
            /* @apply absolute inset-y-0 -right-0.5 w-1 z-20 bg-gold-300 pointer-events-none; */
        }
    }


    .tiptap {
        @apply w-full p-4 focus:outline-none prose prose-sm max-w-none *:first:mt-0 *:last:mb-0;

        table {
            table-layout: fixed;
            width: 100%;
            margin: 0px;
            overflow: hidden;
            border-collapse: collapse;
            /* @apply table-fixed w-full m-0 overflow-hidden border-collapse; */

            th {
                padding-inline: 16px;
            }

            td,
            th {
                position: relative;
                padding-block: 12px;
                border: 1px solid var(--color-gray-400);

                p {
                    /* padding: 1rem; */
                    font-size: var(--text-sm);
                    line-height: var(--text-sm--line-height);

                    &:first-of-type {
                        margin-top: 0 !important;
                    }
                    &:last-of-type {
                        margin-bottom: 0 !important;
                    }
                }
            }

            tr td:first-child {
                padding-left: 1rem;
            }
        }

        img {
            display: block;
            margin: 0;
        }

        .ProseMirror-selectednode [data-resize-handle] {
            display: block;
        }

        [data-resize-handle] {
            display: none;
            position: absolute;
            border-radius: calc(infinity * 1px);
            background-color: var(--color-royal-600);
            z-index: 10;

            /* Corner handles */
            &[data-resize-handle='top-left'],
            &[data-resize-handle='top-right'],
            &[data-resize-handle='bottom-left'],
            &[data-resize-handle='bottom-right'] {
                height: 8px;
                width: 8px;
            }

            &[data-resize-handle='top-left'] {
                top: 0;
                left: 0;
                cursor: nwse-resize;
                translate: -50% -50%;
            }

            &[data-resize-handle='top-right'] {
                top: 0;
                right: 0;
                cursor: nesw-resize;
                translate: 50% -50%;
            }

            &[data-resize-handle='bottom-left'] {
                bottom: 0;
                left: 0;
                cursor: nesw-resize;
                translate: -50% 50%;
            }

            &[data-resize-handle='bottom-right'] {
                bottom: 0;
                right: 0;
                cursor: nwse-resize;
                translate: 40% 40%;
            }
        }

        [data-resize-state='true'] [data-resize-wrapper] {
            /* @apply ring ring-offset-3! ring-royal-400 rounded; */
        }
    }
</style>
