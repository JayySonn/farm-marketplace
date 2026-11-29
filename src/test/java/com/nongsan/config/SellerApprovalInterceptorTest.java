package com.nongsan.config;

import com.nongsan.entity.NguoiDung;
import com.nongsan.entity.SellerApprovalStatus;
import com.nongsan.repository.NguoiDungRepository;
import org.junit.jupiter.api.BeforeEach;
import org.junit.jupiter.api.Test;
import org.springframework.mock.web.MockHttpServletRequest;
import org.springframework.mock.web.MockHttpServletResponse;

import java.util.Optional;

import static org.junit.jupiter.api.Assertions.assertFalse;
import static org.junit.jupiter.api.Assertions.assertTrue;
import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.mockito.Mockito.mock;
import static org.mockito.Mockito.when;

class SellerApprovalInterceptorTest {

    private NguoiDungRepository repository;
    private SellerApprovalInterceptor interceptor;

    @BeforeEach
    void setUp() {
        repository = mock(NguoiDungRepository.class);
        interceptor = new SellerApprovalInterceptor(repository);
    }

    @Test
    void pendingSellerIsRedirectedAwayFromSellingRoutes() throws Exception {
        when(repository.findById(12)).thenReturn(Optional.of(seller(SellerApprovalStatus.PENDING)));
        MockHttpServletRequest request = request("/seller/quan-ly-san-pham");
        request.getSession().setAttribute("user_id", 12);
        MockHttpServletResponse response = new MockHttpServletResponse();

        assertFalse(interceptor.preHandle(request, response, new Object()));
        assertEquals("/seller/trang-thai", response.getRedirectedUrl());
    }

    @Test
    void rejectedSellerIsRedirectedToStatusPage() throws Exception {
        when(repository.findById(12)).thenReturn(Optional.of(seller(SellerApprovalStatus.REJECTED)));
        MockHttpServletRequest request = request("/seller/vi-chu-vuon");
        request.getSession().setAttribute("user_id", 12);
        MockHttpServletResponse response = new MockHttpServletResponse();

        assertFalse(interceptor.preHandle(request, response, new Object()));
        assertEquals("/seller/trang-thai", response.getRedirectedUrl());
    }

    @Test
    void pendingSellerCanOpenProfileAndApprovalStatus() throws Exception {
        when(repository.findById(12)).thenReturn(Optional.of(seller(SellerApprovalStatus.PENDING)));

        for (String path : new String[]{"/seller/ho-so", "/seller/trang-thai"}) {
            MockHttpServletRequest request = request(path);
            request.getSession().setAttribute("user_id", 12);
            assertTrue(interceptor.preHandle(request, new MockHttpServletResponse(), new Object()));
        }
    }

    @Test
    void approvedSellerCanOpenSellingRoutes() throws Exception {
        when(repository.findById(12)).thenReturn(Optional.of(seller(SellerApprovalStatus.APPROVED)));
        MockHttpServletRequest request = request("/seller/quan-ly-san-pham");
        request.getSession().setAttribute("user_id", 12);

        assertTrue(interceptor.preHandle(request, new MockHttpServletResponse(), new Object()));
    }

    private MockHttpServletRequest request(String path) {
        MockHttpServletRequest request = new MockHttpServletRequest();
        request.setRequestURI(path);
        return request;
    }

    private NguoiDung seller(SellerApprovalStatus status) {
        NguoiDung seller = new NguoiDung();
        seller.setVaiTro(2);
        seller.setSellerApprovalStatus(status);
        return seller;
    }
}
