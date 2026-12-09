@load('css/config.css')
@load('js/config.js', 'body')

<div class="mo-admin">
  <header class="mo-head">
    <h2>회원 전용 게시글</h2>
    <p class="mo-head-desc">확장변수가 체크된 게시글을 로그인 회원에게만 보여줍니다.</p>
  </header>

  <form action="./" method="post">
    <input type="hidden" name="module" value="member_only" />
    <input type="hidden" name="act" value="procMember_onlyAdminInsertConfig" />
    <input type="hidden" name="success_return_url" value="{{ getUrl(['module' => 'admin', 'act' => $act]) }}" />

    <!-- 모듈 설정 -->
    <section class="mo-card">
      <div class="mo-card-head">모듈 설정</div>
      <div class="mo-card-body">
        <div class="mo-form-rows">
          <div class="mo-form-row">
            <label class="mo-label" for="mo_target_eid">확장변수 식별자</label>
            <div class="mo-control mo-control-stack">
              <div class="mo-inputwrap mo-input-w">
                <input type="text" id="mo_target_eid" name="target_eid" value="{{ $config->eid }}" class="mo-input-flush" />
              </div>
              <span class="mo-hint">이 식별자의 확장변수 값에 <b>Y</b>가 포함된 글이 회원 전용 글입니다. (체크박스/선택 유형, 값 Y)</span>
            </div>
          </div>
          <div class="mo-form-row">
            <span class="mo-label">목록 표시 방식</span>
            <div class="mo-control mo-control-stack">
              <div class="mo-radios">
                <label class="mo-radio"><input type="radio" name="list_mode" value="hide" class="mo-radio-input" @checked($config->list_mode === 'hide') /> <span>목록에서 숨기기</span></label>
                <label class="mo-radio"><input type="radio" name="list_mode" value="mask" class="mo-radio-input" @checked($config->list_mode === 'mask') /> <span>제목(썸네일) 가리기 ("회원 전용 글입니다.")</span></label>
                <label class="mo-radio"><input type="radio" name="list_mode" value="show" class="mo-radio-input" @checked($config->list_mode === 'show') /> <span>제목(썸네일) 출력</span></label>
              </div>
              <span class="mo-hint">열람 권한이 없는 방문자에게 적용됩니다. 숨기기를 쓰면 페이지마다 보이는 글 수가 줄어들 수 있습니다. <b>제목(썸네일) 가리기</b> 또는 <b>제목(썸네일) 출력</b>을 고르면 아래에서 열람 방법(로그인 또는 비밀번호)을 정할 수 있습니다. 제목(썸네일) 출력은 목록에 제목과 썸네일이 그대로 보이고, 글을 열 때만 열람 권한을 확인합니다.</span>
            </div>
          </div>
          <div class="mo-form-row mo-access-row" @style(['display:none' => $config->list_mode === 'hide'])>
            <span class="mo-label">열람 방법</span>
            <div class="mo-control mo-control-stack">
              <div class="mo-radios">
                <label class="mo-radio"><input type="radio" name="use_password" value="N" class="mo-radio-input" @checked($config->use_password !== 'Y') /> <span>로그인 회원만</span></label>
                <label class="mo-radio"><input type="radio" name="use_password" value="Y" class="mo-radio-input" @checked($config->use_password === 'Y') /> <span>로그인 또는 비밀번호</span></label>
              </div>
              <span class="mo-hint">'로그인 또는 비밀번호'를 고르면 로그인하지 않은 방문자도 <b>비밀번호를 입력해 회원 전용 글을 볼 수 있습니다.</b> (브라우저를 닫을 때까지 유지)</span>
            </div>
          </div>
          <div class="mo-form-row mo-pw-row" @style(['display:none' => $config->list_mode === 'hide' || $config->use_password !== 'Y'])>
            <label class="mo-label" for="mo_view_password">열람 비밀번호</label>
            <div class="mo-control mo-control-stack">
              <div class="mo-inputwrap mo-input-w">
                <input type="password" id="mo_view_password" name="view_password" class="mo-input-flush" autocomplete="new-password" placeholder="변경할 비밀번호 (비우면 유지)" />
              </div>
              @if ($password_is_default)
              <span class="mo-hint mo-hint-warn">현재 <b>기본 비밀번호(00000000)</b>를 사용 중입니다. 누구나 추측하기 쉬우니 변경하는 것을 권장합니다.</span>
              @else
              <span class="mo-hint">현재 <b>직접 지정한 비밀번호</b>를 사용 중입니다. (보안을 위해 저장된 비밀번호는 표시되지 않습니다)</span>
              <label class="mo-radio mo-radio-small"><input type="checkbox" name="reset_password" value="Y" class="mo-radio-input" /> <span>기본 비밀번호(00000000)로 되돌리기</span></label>
              @endif
              <span class="mo-hint">4자 이상 입력해 주세요. 비밀번호를 바꾸면 이미 열람 중인 방문자는 다시 입력해야 합니다.</span>
            </div>
          </div>
          <div class="mo-form-row">
            <span class="mo-label">검색봇 허용</span>
            <div class="mo-control mo-control-stack">
              <label class="mo-radio"><input type="checkbox" name="allow_bots" value="Y" class="mo-radio-input" @checked($config->allow_bots === 'Y') /> <span>구글봇·네이버봇(Yeti)은 로그인 없이 열람 허용</span></label>
              <span class="mo-hint">User-Agent만으로 판단하지 않고, 접속 IP를 역방향 DNS로 검증해 <b>실제 검색봇일 때만</b> 허용합니다. 허용하면 회원 전용 글의 내용이 검색결과 요약이나 캐시에 노출될 수 있으니, 개인정보가 포함된 글이 있다면 사용하지 마세요.</span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 적용할 게시판 -->
    <section class="mo-card" data-mo-picker>
      <div class="mo-card-head">
        적용할 게시판 <span class="mo-card-head-sub">회원 전용 처리를 적용할 게시판 선택</span>
      </div>
      <div class="mo-card-body">
        <p class="mo-note">선택한 게시판에만 적용됩니다. <b>아무것도 선택하지 않으면 모든 게시판에 적용</b>됩니다. (확장변수가 지정된 글만 대상)</p>

        @if (count($board_rows))
        <div class="mo-modtoolbar">
          <div class="mo-modtools">
            <button type="button" class="mo-btn mo-btn-ghost mo-modules-all">전체 선택</button>
            <select name="board_sort" class="mo-select mo-modsort-select" title="게시판 정렬 순서">
              <option value="title" @selected($config->board_sort === 'title')>제목순 (문하우스)</option>
              <option value="mid" @selected($config->board_sort === 'mid')>이름순 (home)</option>
              <option value="created" @selected($config->board_sort === 'created')>생성순</option>
            </select>
          </div>
          <span class="mo-modcount"><b class="mo-modcount-num">0</b>개 선택됨</span>
        </div>

        <div class="mo-modules">
          @foreach ($board_rows as $board)
          <label @class(['mo-module-item', 'mo-is-checked' => $board->checked]) data-title="{{ $board->title }}" data-mid="{{ $board->mid }}" data-srl="{{ $board->module_srl }}">
            <input type="checkbox" name="module_srls[]" value="{{ $board->module_srl }}" class="mo-module-input" @checked($board->checked) />
            <span class="mo-module-text">
              <span class="mo-module-name"><span>{{ $board->title }}</span></span>
              <span class="mo-module-meta">{{ $board->mid }} <span class="mo-module-sep">·</span> BOARD</span>
            </span>
          </label>
          @endforeach
        </div>
        @else
        <p class="mo-empty-modules">표시할 게시판이 없습니다.</p>
        @endif
      </div>
    </section>

    <!-- 열람 가능한 회원그룹 -->
    <section class="mo-card" data-mo-picker>
      <div class="mo-card-head">
        열람 가능한 회원그룹 <span class="mo-card-head-sub">회원 전용 글을 볼 수 있는 그룹 선택</span>
      </div>
      <div class="mo-card-body">
        <p class="mo-note">선택하지 않으면 <b>로그인한 회원 모두</b>가 볼 수 있습니다. 그룹을 선택하면 해당 그룹의 회원만 볼 수 있습니다. 관리자는 항상 볼 수 있습니다.</p>

        @if (count($group_rows))
        <div class="mo-modtoolbar">
          <div class="mo-modtools">
            <button type="button" class="mo-btn mo-btn-ghost mo-modules-all">전체 선택</button>
          </div>
          <span class="mo-modcount"><b class="mo-modcount-num">0</b>개 선택됨</span>
        </div>

        <div class="mo-modules">
          @foreach ($group_rows as $group)
          <label @class(['mo-module-item', 'mo-is-checked' => $group->checked])>
            <input type="checkbox" name="group_srls[]" value="{{ $group->group_srl }}" class="mo-module-input" @checked($group->checked) />
            <span class="mo-module-text">
              <span class="mo-module-name">
                <span>{{ $group->title }}</span>
                @if ($group->is_admin)<span class="mo-module-tag">관리자</span>@endif
                @if ($group->is_default)<span class="mo-module-tag mo-module-tag-muted">기본</span>@endif
              </span>
              <span class="mo-module-meta">group <span class="mo-module-sep">·</span> {{ $group->group_srl }}</span>
            </span>
          </label>
          @endforeach
        </div>
        @else
        <p class="mo-empty-modules">표시할 회원그룹이 없습니다.</p>
        @endif
      </div>
    </section>

    <!-- 열람 레벨 -->
    <section class="mo-card">
      <div class="mo-card-head">
        열람 레벨 <span class="mo-card-head-sub">글마다 레벨을 지정해 본문 보기를 제한</span>
      </div>
      <div class="mo-card-body">
        <p class="mo-note">글의 확장변수 <b>{{ $config->level_eid }}</b> 에 숫자를 입력하면, <b>그 숫자 이상의 레벨인 방문자만</b> 본문을 볼 수 있습니다. 비워 두거나 0이면 제한이 없습니다. 방문자 레벨은 <b>회원 &gt; 포인트 &gt; 레벨 설정</b>의 기준(포인트가 쌓일수록 상승)을 따르며, 비로그인 방문자는 레벨 0, 관리자는 항상 볼 수 있습니다.</p>
        <div class="mo-form-rows">
          <div class="mo-form-row">
            <label class="mo-label" for="mo_level_eid">레벨 확장변수 식별자</label>
            <div class="mo-control mo-control-stack">
              <div class="mo-inputwrap mo-input-w">
                <input type="text" id="mo_level_eid" name="level_eid" value="{{ $config->level_eid }}" class="mo-input-flush" />
              </div>
              <span class="mo-hint">이 식별자의 확장변수 값(숫자)이 방문자 레벨보다 크면 본문을 볼 수 없습니다. 게시판 확장변수 관리에서 같은 식별자로 <b>텍스트</b> 유형 변수를 만들어 주세요. (기본 read_level_rh, 영문으로 시작하는 영문/숫자/밑줄)</span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 게시글 승인 (post_approval 애드온 통합) -->
    <section class="mo-card">
      <div class="mo-card-head">
        게시글 승인 <span class="mo-card-head-sub">지정한 회원그룹의 새 글을 관리자 승인 후 공개</span>
      </div>
      <div class="mo-card-body">
        <p class="mo-note">사용하면 대상 회원이 새 글을 쓸 때 <b>비밀글 또는 비공개</b>로 저장되고, 글을 수정해도 상태는 바뀌지 않습니다. 공개 전환(승인)은 <b>관리자와 해당 게시판 관리자</b>만 할 수 있습니다. 임시저장 글은 등록할 때 적용됩니다.</p>
        <div class="mo-form-rows">
          <div class="mo-form-row">
            <span class="mo-label">사용</span>
            <div class="mo-control mo-control-stack">
              <label class="mo-radio"><input type="checkbox" name="approval_use" value="Y" class="mo-radio-input" @checked($config->approval_use === 'Y') /> <span>게시글 승인 사용</span></label>
              <span class="mo-hint">기존 <b>post_approval</b> 애드온을 쓰고 있었다면 중복 적용되지 않도록 애드온은 꺼 주세요.</span>
            </div>
          </div>
          <div class="mo-form-row">
            <span class="mo-label">저장 상태</span>
            <div class="mo-control mo-control-stack">
              <div class="mo-radios">
                <label class="mo-radio"><input type="radio" name="approval_status" value="SECRET" class="mo-radio-input" @checked($config->approval_status === 'SECRET') /> <span>비밀글 (작성자 본인과 관리자만 열람)</span></label>
                <label class="mo-radio"><input type="radio" name="approval_status" value="PRIVATE" class="mo-radio-input" @checked($config->approval_status === 'PRIVATE') /> <span>비공개 (승인 대기)</span></label>
              </div>
              <span class="mo-hint"><b>비밀글</b>은 모든 방문자의 목록에 보이고 권한 없는 방문자에게는 제목이 가려집니다. 승인은 관리자가 글을 수정해 비밀글 체크를 풀고 저장하면 됩니다.<br /><b>비공개</b>로 저장된 글은 일반 방문자의 게시판 목록에 나오지 않고, <b>관리자·게시판 관리자</b>의 목록에만 제목 앞에 <b>[승인 대기]</b>가 붙어 보입니다. 승인 대기 글을 열면 본문 위에 <b>공개로 승인 / 비밀글로 승인</b> 버튼이 나타납니다.</span>
            </div>
          </div>
          <div class="mo-form-row">
            <span class="mo-label">비밀글 제목</span>
            <div class="mo-control mo-control-stack">
              <label class="mo-radio"><input type="checkbox" name="approval_mask_title" value="Y" class="mo-radio-input" @checked($config->approval_mask_title === 'Y') /> <span>권한 없는 방문자에게 제목을 "비밀글입니다."로 가리기</span></label>
              <span class="mo-hint">아래에서 선택한 게시판(비우면 모든 게시판)의 비밀글에 적용됩니다. 작성자 본인, 관리자, 게시판 관리자에게는 원래 제목이 보입니다.</span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 승인 대상 회원그룹 -->
    <section class="mo-card" data-mo-picker>
      <div class="mo-card-head">
        승인 대상 회원그룹 <span class="mo-card-head-sub">새 글이 승인 대기로 저장될 그룹 선택</span>
      </div>
      <div class="mo-card-body">
        <p class="mo-note">아무것도 선택하지 않으면 <b>관리자를 제외한 모든 사용자(비회원 포함)</b>가 대상입니다. <b>비로그인</b>만 선택하면 비회원 글만 승인 대기로 저장되고, 그룹을 함께 선택하면 비회원과 해당 그룹 회원이 대상입니다.</p>

        @if (count($group_rows))
        <div class="mo-modtoolbar">
          <div class="mo-modtools">
            <button type="button" class="mo-btn mo-btn-ghost mo-modules-all">전체 선택</button>
          </div>
          <span class="mo-modcount"><b class="mo-modcount-num">0</b>개 선택됨</span>
        </div>

        <div class="mo-modules">
          <label @class(['mo-module-item', 'mo-is-checked' => $config->approval_guest === 'Y'])>
            <input type="checkbox" name="approval_guest" value="Y" class="mo-module-input" @checked($config->approval_guest === 'Y') />
            <span class="mo-module-text">
              <span class="mo-module-name"><span>비로그인</span><span class="mo-module-tag mo-module-tag-muted">비회원</span></span>
              <span class="mo-module-meta">guest</span>
            </span>
          </label>
          @foreach ($group_rows as $group)
          <label @class(['mo-module-item', 'mo-is-checked' => $group->approval_checked])>
            <input type="checkbox" name="approval_group_srls[]" value="{{ $group->group_srl }}" class="mo-module-input" @checked($group->approval_checked) />
            <span class="mo-module-text">
              <span class="mo-module-name">
                <span>{{ $group->title }}</span>
                @if ($group->is_admin)<span class="mo-module-tag">관리자</span>@endif
                @if ($group->is_default)<span class="mo-module-tag mo-module-tag-muted">기본</span>@endif
              </span>
              <span class="mo-module-meta">group <span class="mo-module-sep">·</span> {{ $group->group_srl }}</span>
            </span>
          </label>
          @endforeach
        </div>
        @else
        <p class="mo-empty-modules">표시할 회원그룹이 없습니다.</p>
        @endif
      </div>
    </section>

    <!-- 승인 적용 게시판 -->
    <section class="mo-card" data-mo-picker>
      <div class="mo-card-head">
        승인 적용 게시판 <span class="mo-card-head-sub">게시글 승인을 적용할 게시판 선택</span>
      </div>
      <div class="mo-card-body">
        <p class="mo-note">선택하지 않으면 <b>모든 게시판</b>에 적용됩니다. 위의 '적용할 게시판'(회원 전용)과는 따로 설정됩니다.</p>

        @if (count($board_rows))
        <div class="mo-modtoolbar">
          <div class="mo-modtools">
            <button type="button" class="mo-btn mo-btn-ghost mo-modules-all">전체 선택</button>
          </div>
          <span class="mo-modcount"><b class="mo-modcount-num">0</b>개 선택됨</span>
        </div>

        <div class="mo-modules">
          @foreach ($board_rows as $board)
          <label @class(['mo-module-item', 'mo-is-checked' => $board->approval_checked])>
            <input type="checkbox" name="approval_module_srls[]" value="{{ $board->module_srl }}" class="mo-module-input" @checked($board->approval_checked) />
            <span class="mo-module-text">
              <span class="mo-module-name"><span>{{ $board->title }}</span></span>
              <span class="mo-module-meta">{{ $board->mid }} <span class="mo-module-sep">·</span> BOARD</span>
            </span>
          </label>
          @endforeach
        </div>
        @else
        <p class="mo-empty-modules">표시할 게시판이 없습니다.</p>
        @endif
      </div>
    </section>

    <div class="mo-savebar">
      <button type="submit" class="mo-btn mo-btn-primary">설정 저장</button>
    </div>
  </form>
</div>
